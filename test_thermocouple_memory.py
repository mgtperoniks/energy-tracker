
"""
THERMOCOUPLE DIRECT HISTORY INVESTIGATION
Interface : USB-to-RS485 COM7
Protocol  : Modbus RTU
Slave ID  : 1
Function  : FC03 - READ ONLY
Registers : Address 0-2
Interval  : 1 second
Duration  : 10 minutes

IMPORTANT:
This script does NOT read undocumented registers.
It tests whether documented registers change during
new measurements and K2 history navigation.
STRICT READ-ONLY.
"""

import time
import json
import csv
from datetime import datetime
from pymodbus.client import ModbusSerialClient

# ==================================================
# CONFIGURATION
# ==================================================

PORT = "COM7"
SLAVE_ID = 1

START_ADDR = 0
REG_COUNT = 3

INTERVAL_SEC = 1.0
TOTAL_ITERATIONS = 600
TIMEOUT_SEC = 3

CSV_FILE = "thermocouple_history_direct.csv"
JSON_FILE = "thermocouple_history_direct.json"

REGISTER_NAMES = {
    0: "Measurement Result Number (40001)",
    1: "Display Value (40002)",
    2: "Thermocouple Gun Number (40003)"
}


def timestamp():
    return datetime.now().strftime("%Y-%m-%d %H:%M:%S")


def main():

    records = []
    success_count = 0
    fail_count = 0
    change_count = 0

    previous_registers = None
    start_time = datetime.now()

    print("=" * 75)
    print("THERMOCOUPLE DIRECT HISTORY INVESTIGATION")
    print("=" * 75)
    print(f"Interface       : USB-RS485 {PORT}")
    print(f"Slave ID        : {SLAVE_ID}")
    print("Serial          : 9600 / 8N1")
    print("Function        : FC03 READ ONLY")
    print("Registers       : Address 0, 1, 2")
    print(f"Interval        : {INTERVAL_SEC} second")
    print(f"Iterations      : {TOTAL_ITERATIONS}")
    print(f"Duration        : Approximately {TOTAL_ITERATIONS / 60:.0f} minutes")
    print("=" * 75)

    print("\nINSTRUKSI:")
    print("1. Jalankan script.")
    print("2. Lakukan satu pengukuran thermocouple baru.")
    print("3. Tekan K2 beberapa kali untuk melihat history.")
    print("4. Biarkan script tetap berjalan.")
    print("5. Setelah selesai, tekan Ctrl+C.")
    print("\nSemua pembacaan hanya FC03 (READ ONLY).")
    input("\nTekan ENTER untuk memulai...")

    client = ModbusSerialClient(
        method="rtu",
        port=PORT,
        baudrate=9600,
        bytesize=8,
        parity="N",
        stopbits=1,
        timeout=TIMEOUT_SEC
    )

    print("\nMenghubungkan COM7...")

    if not client.connect():
        print("ERROR: Tidak dapat membuka COM7.")
        return

    print("COM7 CONNECTED.")
    print("\nMulai monitoring...\n")

    fields = [
        "iteration",
        "timestamp",
        "elapsed_seconds",
        "status",
        "measurement_number",
        "display_value",
        "gun_number",
        "register_0_hex",
        "register_1_hex",
        "register_2_hex",
        "register_changed",
        "changed_registers",
        "raw_registers",
        "error"
    ]

    try:
        with open(CSV_FILE, "w", newline="", encoding="utf-8-sig") as csvfile:

            writer = csv.DictWriter(csvfile, fieldnames=fields)
            writer.writeheader()
            csvfile.flush()

            for i in range(1, TOTAL_ITERATIONS + 1):

                loop_start = time.monotonic()
                ts = timestamp()

                elapsed = round(
                    (datetime.now() - start_time).total_seconds(), 2
                )

                row = {
                    "iteration": i,
                    "timestamp": ts,
                    "elapsed_seconds": elapsed,
                    "status": "UNKNOWN",
                    "measurement_number": None,
                    "display_value": None,
                    "gun_number": None,
                    "register_0_hex": None,
                    "register_1_hex": None,
                    "register_2_hex": None,
                    "register_changed": False,
                    "changed_registers": "",
                    "raw_registers": "",
                    "error": ""
                }

                try:
                    response = client.read_holding_registers(
                        address=START_ADDR,
                        count=REG_COUNT,
                        slave=SLAVE_ID
                    )

                    if response is None or response.isError():

                        fail_count += 1
                        row["status"] = "ERROR"
                        row["error"] = str(response)

                        print(
                            f"[{ts}] #{i:03d} ERROR: {response}"
                        )

                    else:

                        regs = response.registers

                        if len(regs) != REG_COUNT:
                            raise ValueError(
                                f"Expected {REG_COUNT} registers, "
                                f"received {len(regs)}"
                            )

                        regs = [int(v) for v in regs]

                        r0, r1, r2 = regs

                        success_count += 1

                        row.update({
                            "status": "OK",
                            "measurement_number": r0,
                            "display_value": r1,
                            "gun_number": r2,
                            "register_0_hex": f"0x{r0:04X}",
                            "register_1_hex": f"0x{r1:04X}",
                            "register_2_hex": f"0x{r2:04X}",
                            "raw_registers": json.dumps(regs)
                        })

                        changed = []

                        if previous_registers is not None:
                            for idx in range(REG_COUNT):
                                if regs[idx] != previous_registers[idx]:
                                    changed.append(
                                        f"4000{idx + 1}: "
                                        f"{previous_registers[idx]}"
                                        f" -> {regs[idx]}"
                                    )

                        if changed:
                            change_count += 1
                            row["register_changed"] = True
                            row["changed_registers"] = " | ".join(changed)

                            print("\n" + "!" * 65)
                            print(f"REGISTER CHANGE DETECTED - #{i}")
                            for item in changed:
                                print(item)
                            print("!" * 65 + "\n")

                        previous_registers = regs.copy()

                        print(
                            f"[{ts}] #{i:03d} "
                            f"REG=[{r0}, {r1}, {r2}] "
                            f"{'CHANGED' if changed else 'OK'}"
                        )

                except Exception as exc:

                    fail_count += 1
                    row["status"] = "EXCEPTION"
                    row["error"] = str(exc)

                    print(
                        f"[{ts}] #{i:03d} EXCEPTION: {exc}"
                    )

                records.append(row)

                writer.writerow(row)
                csvfile.flush()

                remaining = INTERVAL_SEC - (
                    time.monotonic() - loop_start
                )

                if i < TOTAL_ITERATIONS and remaining > 0:
                    time.sleep(remaining)

    except KeyboardInterrupt:
        print("\n\nMonitoring dihentikan oleh pengguna.")

    finally:
        client.close()
        print("COM7 ditutup.")

        metadata = {
            "interface": "USB-RS485",
            "port": PORT,
            "slave_id": SLAVE_ID,
            "function_code": 3,
            "start_address": START_ADDR,
            "register_count": REG_COUNT,
            "interval_seconds": INTERVAL_SEC,
            "start_time": start_time.isoformat(),
            "end_time": datetime.now().isoformat(),
            "total_iterations": len(records),
            "successful_reads": success_count,
            "failed_reads": fail_count,
            "register_change_events": change_count,
            "read_only": True,
            "records": records
        }

        with open(JSON_FILE, "w", encoding="utf-8") as jf:
            json.dump(metadata, jf, indent=2)

        print("\n" + "=" * 75)
        print("MONITORING SUMMARY")
        print("=" * 75)
        print(f"Total reads       : {len(records)}")
        print(f"Successful reads  : {success_count}")
        print(f"Failed reads      : {fail_count}")
        print(f"Change events     : {change_count}")
        print(f"CSV output        : {CSV_FILE}")
        print(f"JSON output       : {JSON_FILE}")
        print("=" * 75)

        print("\nRegister definitions:")
        for addr, name in REGISTER_NAMES.items():
            print(f"Address {addr}: {name}")

        print("\nIMPORTANT:")
        print("Register changes do not automatically prove")
        print("that historical records are being transferred.")
        print("Only documented registers 40001-40003 were read.")
        print("No Modbus write command was executed.")


if __name__ == "__main__":
    main()
