"""
Thermocouple Controller Memory Monitoring Script
Target: USR Gateway 10.88.8.16:502 | Modbus Slave ID: 1
PyModbus Version: 3.5.4 | Method: FC03 (Read Holding Registers, Addr 0-2)
Interval: 2s | Iterations: 10
Outputs: thermocouple_memory_log.json & thermocouple_memory_log.csv
STRICT READ-ONLY: Tidak menulis register apa pun.
"""

import time
import json
import csv
import struct
from datetime import datetime
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusIOException, ConnectionException
from pymodbus.pdu import ExceptionResponse

# --- KONFIGURASI TARGET ---
GATEWAY_IP = "10.88.8.16"
GATEWAY_PORT = 502
SLAVE_ID = 1
START_ADDR = 0
REG_COUNT = 3
TOTAL_ITERATIONS = 10
INTERVAL_SEC = 2.0
TIMEOUT_SEC = 3.0

JSON_FILE = "thermocouple_memory_log.json"
CSV_FILE = "thermocouple_memory_log.csv"

REGISTER_NAMES = {
    0: "Measurement Result Number (40001)",
    1: "Display Value (40002)",
    2: "Thermocouple Gun Number (40003)"
}

def to_signed_16(val):
    return struct.unpack('>h', struct.pack('>H', val & 0xFFFF))[0]

def main():
    print("=" * 80)
    print("THERMOCOUPLE CONTROLLER MEMORY MONITORING (FC03)")
    print("=" * 80)
    print(f"Gateway         : {GATEWAY_IP}:{GATEWAY_PORT}")
    print(f"Slave Address   : {SLAVE_ID}")
    print(f"Target Registers: Address {START_ADDR} to {START_ADDR + REG_COUNT - 1} (Count: {REG_COUNT})")
    print(f"Sampling        : {TOTAL_ITERATIONS} iterasi, jeda {INTERVAL_SEC} detik")
    print(f"Safety Mode     : STRICT READ-ONLY (FC03)")
    print("=" * 80)

    # Inisialisasi TCP Client
    client = ModbusTcpClient(GATEWAY_IP, port=GATEWAY_PORT, timeout=TIMEOUT_SEC)
    print("\n[+] Menghubungkan socket TCP ke gateway USR...")
    if not client.connect():
        print("[-] GAGAL: Tidak dapat membuka socket TCP ke gateway USR.")
        return

    print("[+] Socket TCP terbuka. Memulai pengujian berkala...\n")

    print("-" * 88)
    print(f"{'No':<4} | {'Timestamp':<19} | {'Meas # (0)':<10} | {'Display (1)':<11} | {'Gun # (2)':<9} | {'Hex Addr 0-2':<18} | {'Status':<6}")
    print("-" * 88)

    session_records = []
    csv_rows = []

    success_count = 0
    fail_count = 0

    try:
        for i in range(1, TOTAL_ITERATIONS + 1):
            ts = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
            record = {
                "iteration": i,
                "timestamp": ts,
                "connection_status": "CONNECTED",
                "modbus_status": "UNKNOWN",
                "raw_registers": None,
                "registers_detail": [],
                "error_message": None
            }

            try:
                # Baca holding registers dengan parameter slave=1 (PyModbus 3.5.4)
                try:
                    rr = client.read_holding_registers(address=START_ADDR, count=REG_COUNT, slave=SLAVE_ID)
                except TypeError:
                    rr = client.read_holding_registers(address=START_ADDR, count=REG_COUNT, unit=SLAVE_ID)

                if isinstance(rr, ExceptionResponse):
                    record["modbus_status"] = f"EXCEPTION_0{rr.exception_code}"
                    record["error_message"] = f"Modbus Exception: Code {rr.exception_code}"
                    print(f"{i:<4} | {ts:<19} | {'-':<10} | {'-':<11} | {'-':<9} | {'-':<18} | EXCEPTION")
                    fail_count += 1

                elif isinstance(rr, ModbusIOException):
                    record["modbus_status"] = "TIMEOUT"
                    record["error_message"] = f"ModbusIOException: {rr}"
                    print(f"{i:<4} | {ts:<19} | {'-':<10} | {'-':<11} | {'-':<9} | {'-':<18} | TIMEOUT")
                    fail_count += 1

                elif rr is None or rr.isError():
                    record["modbus_status"] = "ERROR"
                    record["error_message"] = str(rr)
                    print(f"{i:<4} | {ts:<19} | {'-':<10} | {'-':<11} | {'-':<9} | {'-':<18} | ERROR")
                    fail_count += 1

                elif hasattr(rr, 'registers') and rr.registers is not None:
                    regs = rr.registers
                    record["modbus_status"] = "OK"
                    record["raw_registers"] = regs

                    r0_u16 = regs[0] & 0xFFFF
                    r1_u16 = regs[1] & 0xFFFF
                    r2_u16 = regs[2] & 0xFFFF

                    hex_summary = f"0x{r0_u16:04X} 0x{r1_u16:04X} 0x{r2_u16:04X}"

                    for idx, val in enumerate(regs):
                        addr = START_ADDR + idx
                        u16 = val & 0xFFFF
                        s16 = to_signed_16(u16)
                        record["registers_detail"].append({
                            "address": addr,
                            "name": REGISTER_NAMES.get(addr, f"Register {addr}"),
                            "unsigned_16": u16,
                            "signed_16": s16,
                            "hex": f"0x{u16:04X}",
                            "binary": f"0b{u16:016b}"
                        })

                    csv_rows.append({
                        "iteration": i,
                        "timestamp": ts,
                        "status": "OK",
                        "measurement_number": r0_u16,
                        "display_value": r1_u16,
                        "gun_number": r2_u16,
                        "reg0_hex": f"0x{r0_u16:04X}",
                        "reg1_hex": f"0x{r1_u16:04X}",
                        "reg2_hex": f"0x{r2_u16:04X}",
                        "raw_registers": json.dumps(regs)
                    })

                    print(f"{i:<4} | {ts:<19} | {r0_u16:<10} | {r1_u16:<11} | {r2_u16:<9} | {hex_summary:<18} | OK")
                    success_count += 1
                else:
                    record["modbus_status"] = "NO_REGISTERS"
                    record["error_message"] = "Response has no registers attribute"
                    print(f"{i:<4} | {ts:<19} | {'-':<10} | {'-':<11} | {'-':<9} | {'-':<18} | NO_DATA")
                    fail_count += 1

            except Exception as read_err:
                record["modbus_status"] = "EXCEPTION"
                record["error_message"] = str(read_err)
                print(f"{i:<4} | {ts:<19} | {'-':<10} | {'-':<11} | {'-':<9} | {'-':<18} | FAIL")
                fail_count += 1

            session_records.append(record)

            # Jeda antar iterasi (kecuali iterasi terakhir)
            if i < TOTAL_ITERATIONS:
                time.sleep(INTERVAL_SEC)

    finally:
        client.close()
        print("-" * 88)
        print("[+] Socket TCP ke USR ditutup dengan aman.")

    print("\n" + "=" * 80)
    print("RINGKASAN EKSPERIMEN")
    print("=" * 80)
    print(f"Total Iterasi         : {TOTAL_ITERATIONS}")
    print(f"Pembacaan Sukses (OK) : {success_count}")
    print(f"Pembacaan Gagal/Error : {fail_count}")

    # Simpan ke JSON
    metadata = {
        "gateway_ip": GATEWAY_IP,
        "gateway_port": GATEWAY_PORT,
        "slave_id": SLAVE_ID,
        "function_code": 3,
        "start_address": START_ADDR,
        "count": REG_COUNT,
        "interval_seconds": INTERVAL_SEC,
        "total_iterations": TOTAL_ITERATIONS,
        "successful_reads": success_count,
        "failed_reads": fail_count,
        "records": session_records
    }
    try:
        with open(JSON_FILE, 'w') as jf:
            json.dump(metadata, jf, indent=2)
        print(f"[+] Output JSON berhasil disimpan : {JSON_FILE}")
    except Exception as je:
        print(f"[-] Gagal menyimpan JSON: {je}")

    # Simpan ke CSV
    try:
        if csv_rows:
            fields = [
                "iteration", "timestamp", "status",
                "measurement_number", "display_value", "gun_number",
                "reg0_hex", "reg1_hex", "reg2_hex", "raw_registers"
            ]
            with open(CSV_FILE, 'w', newline='') as cf:
                writer = csv.DictWriter(cf, fieldnames=fields)
                writer.writeheader()
                writer.writerows(csv_rows)
            print(f"[+] Output CSV berhasil disimpan  : {CSV_FILE}")
        else:
            print("[-] Tidak ada baris sukses untuk ditulis ke CSV.")
    except Exception as ce:
        print(f"[-] Gagal menyimpan CSV: {ce}")

    print("=" * 80)
    print("[!] CATATAN INTERPRETASI HASIL:")
    print("    - Jika nilai Address 0-2 konstan (misal: 2, 9999, 9999), controller sedang menyajikan snapshot memori terakhir.")
    print("    - Nilai 9999 TIDAK boleh diinterpretasikan sebagai temperatur aktual.")
    print("    - Pembacaan ini murni READ-ONLY dan tidak mengubah data apa pun pada controller.")
    print("=" * 80)

if __name__ == "__main__":
    main()
