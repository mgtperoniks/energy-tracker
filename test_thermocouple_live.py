"""
Thermocouple Controller K2 History Scan & Live Monitoring Experiment
Reference Manual: 无线测温仪.doc (REV 4.0, Page 7 History Mode)
Target: USR Gateway 10.88.8.16:502 | Modbus Slave ID: 1 (9600/N/8/1)
PyModbus Version: 3.5.4 | Function Code: FC03 (Read Holding Registers, Addr 0-2)
Polling Interval: 1.0s | Total Duration: 600s (10 minutes / ~600 polls)
Outputs: thermocouple_history_scan.json & thermocouple_history_scan.csv
SAFETY: STRICT READ-ONLY (FC03 only). Never writes registers or modifies configuration.
"""

import csv
import json
import struct
import time
from datetime import datetime
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusIOException
from pymodbus.pdu import ExceptionResponse

# --- KONFIGURASI EKSPERIMEN (10 MENIT / K2 HISTORY SCAN) ---
GATEWAY_IP = "10.88.8.16"
GATEWAY_PORT = 502
SLAVE_ID = 1
START_ADDR = 0
REG_COUNT = 3

POLL_INTERVAL_SEC = 1.0
DURATION_SEC = 600  # 10 menit (~600 pembacaan @ 1 detik)
TIMEOUT_SEC = 3.0

JSON_OUTPUT = "thermocouple_history_scan.json"
CSV_OUTPUT = "thermocouple_history_scan.csv"

REGISTER_DEFINITIONS = [
    {"python_address": 0, "manual_address": 40001, "name": "Measurement Result Number"},
    {"python_address": 1, "manual_address": 40002, "name": "Display Value"},
    {"python_address": 2, "manual_address": 40003, "name": "Thermocouple Gun Number"},
]


def now_ms() -> str:
    """Timestamp lokal dengan presisi milidetik (YYYY-MM-DD HH:MM:SS.mmm)."""
    return datetime.now().strftime("%Y-%m-%d %H:%M:%S.%f")[:-3]


def to_signed_16(val: int) -> int:
    return struct.unpack(">h", struct.pack(">H", val & 0xFFFF))[0]


def classify_display_state(meas_num: int, display_val: int, gun_num: int, meas_changed: bool) -> str:
    """
    Klasifikasi konservatif berdasarkan manual REV 4.0 tanpa menebak angka temperatur:
    1. TIME_DISPLAY hanya jika Display Value (40002) DAN Gun Number (40003) sama-sama sentinel (0 atau 9999).
    2. MEAS_CHANGED_UNCONFIRMED jika 40001 berubah (bisa karena rekaman histori K2 berpindah atau pengukuran baru)
       dan keduanya bukan sentinel.
    3. DISPLAY_VALUE_UNCONFIRMED jika 40001 tidak berubah dan keduanya bukan sentinel
       (bisa berupa layar bulan-tanggal, jam-menit, temperatur histori, atau tampilan aktif).
    4. PARTIAL_SENTINEL jika hanya salah satu dari 40002/40003 bernilai 0 atau 9999.
    """
    sentinels = (0, 9999)
    disp_is_sentinel = display_val in sentinels
    gun_is_sentinel = gun_num in sentinels

    if disp_is_sentinel and gun_is_sentinel:
        return "TIME_DISPLAY"

    if not disp_is_sentinel and not gun_is_sentinel:
        if meas_changed:
            return "MEAS_CHANGED_UNCONFIRMED"
        return "DISPLAY_VALUE_UNCONFIRMED"

    if meas_changed:
        return "MEAS_CHANGED_PARTIAL_SENTINEL"
    return "PARTIAL_SENTINEL_UNCONFIRMED"


def save_json_snapshot(payload: dict, filepath: str) -> None:
    with open(filepath, "w", encoding="utf-8") as jf:
        json.dump(payload, jf, indent=2, ensure_ascii=False)


def main() -> None:
    max_iterations = int(DURATION_SEC // POLL_INTERVAL_SEC)

    print("=" * 116)
    print("EKSPERIMEN THERMOCOUPLE K2 HISTORY SCAN (REV 4.0) — STRICT READ-ONLY (FC03)")
    print("=" * 116)
    print(f"Gateway USR     : {GATEWAY_IP}:{GATEWAY_PORT} | Slave ID: {SLAVE_ID} (PyModbus 3.5.4 slave={SLAVE_ID})")
    print(f"Register FC03   : Addr 0 (40001 Meas#), Addr 1 (40002 Display), Addr 2 (40003 Gun#)")
    print(f"Parameter       : Durasi {DURATION_SEC}s ({max_iterations} iterasi) | Interval {POLL_INTERVAL_SEC}s | Timeout {TIMEOUT_SEC}s")
    print(f"File Output     : {JSON_OUTPUT}, {CSV_OUTPUT}")
    print("Operasi         : Tanpa input keyboard. Tekan Ctrl+C hanya jika ingin menghentikan lebih awal.")
    print("=" * 116)

    client = ModbusTcpClient(GATEWAY_IP, port=GATEWAY_PORT, timeout=TIMEOUT_SEC)
    print("\n[+] Menghubungkan socket TCP awal ke USR Gateway...")
    if not client.connect():
        print("[-] GAGAL membuka koneksi awal TCP ke 10.88.8.16:502. Periksa koneksi jaringan/gateway sebelum berjalan ke panel.")
        return

    print("[+] Terhubung! Polling berjalan otomatis selama 10 menit. Silakan menuju display Thermocouple (tombol K2)...\n")
    header = (
        f"{'Iter':<5} | {'Timestamp (ms)':<23} | {'40001':<6} | {'40002':<6} | {'40003':<6} | "
        f"{'Changed Registers':<21} | {'Raw Hex [0,1,2]':<20} | {'Status'}"
    )
    print("-" * len(header))
    print(header)
    print("-" * len(header))

    csv_fields = [
        "iteration",
        "timestamp_ms",
        "comm_status",
        "reg_40001_u16",
        "reg_40001_s16",
        "reg_40001_hex",
        "reg_40002_u16",
        "reg_40002_s16",
        "reg_40002_hex",
        "reg_40003_u16",
        "reg_40003_s16",
        "reg_40003_hex",
        "changed_40001",
        "changed_40002",
        "changed_40003",
        "changed_summary",
        "display_state_note",
        "raw_registers",
        "error_message",
    ]

    all_records = []
    register_change_events = []
    prev_regs_u16 = None  # Menyimpan tuple (r0_u16, r1_u16, r2_u16) dari pembacaan sukses sebelumnya
    success_count = 0
    fail_count = 0
    start_ts = now_ms()
    run_start_mono = time.monotonic()

    csv_file = open(CSV_OUTPUT, "w", newline="", encoding="utf-8")
    csv_writer = csv.DictWriter(csv_file, fieldnames=csv_fields)
    csv_writer.writeheader()
    csv_file.flush()

    try:
        for i in range(1, max_iterations + 1):
            iter_start_mono = time.monotonic()
            ts = now_ms()

            record = {
                "iteration": i,
                "timestamp": ts,
                "comm_status": "UNKNOWN",
                "measurement_number_40001": None,
                "display_value_40002": None,
                "gun_number_40003": None,
                "raw_registers": None,
                "registers_detail": [],
                "changes": {
                    "any_changed": False,
                    "changed_registers": [],
                    "reg_40001_changed": False,
                    "reg_40002_changed": False,
                    "reg_40003_changed": False,
                },
                "display_state_note": "NONE",
                "error_message": None,
            }

            try:
                if not client.connected:
                    client.connect()

                # STRICT READ-ONLY: Hanya FC03 pada address=0, count=3, slave=1
                rr = client.read_holding_registers(address=START_ADDR, count=REG_COUNT, slave=SLAVE_ID)

                if isinstance(rr, ExceptionResponse):
                    record["comm_status"] = f"MODBUS_EXC_0x{rr.exception_code:02X}"
                    record["error_message"] = f"Modbus Exception Code {rr.exception_code}"
                    fail_count += 1
                    print(
                        f"{i:<5} | {ts:<23} | {'-':<6} | {'-':<6} | {'-':<6} | "
                        f"{'-':<21} | {'-':<20} | {record['comm_status']}"
                    )

                elif isinstance(rr, ModbusIOException):
                    record["comm_status"] = "TIMEOUT"
                    record["error_message"] = str(rr)
                    fail_count += 1
                    print(
                        f"{i:<5} | {ts:<23} | {'-':<6} | {'-':<6} | {'-':<6} | "
                        f"{'-':<21} | {'-':<20} | TIMEOUT"
                    )

                elif rr is None or rr.isError() or not hasattr(rr, "registers") or rr.registers is None or len(rr.registers) < REG_COUNT:
                    record["comm_status"] = "READ_ERROR"
                    record["error_message"] = repr(rr)
                    fail_count += 1
                    print(
                        f"{i:<5} | {ts:<23} | {'-':<6} | {'-':<6} | {'-':<6} | "
                        f"{'-':<21} | {'-':<20} | READ_ERROR"
                    )

                else:
                    regs = [int(v) for v in rr.registers[:REG_COUNT]]
                    u16_vals = [v & 0xFFFF for v in regs]
                    s16_vals = [to_signed_16(v) for v in u16_vals]
                    hex_vals = [f"0x{v:04X}" for v in u16_vals]

                    r0_u16, r1_u16, r2_u16 = u16_vals
                    r0_s16, r1_s16, r2_s16 = s16_vals

                    changed_flags = [False, False, False]
                    changed_labels = []
                    step_events = []

                    if prev_regs_u16 is not None:
                        for idx in range(REG_COUNT):
                            if u16_vals[idx] != prev_regs_u16[idx]:
                                changed_flags[idx] = True
                                reg_def = REGISTER_DEFINITIONS[idx]
                                changed_labels.append(str(reg_def["manual_address"]))
                                prev_u16 = prev_regs_u16[idx]
                                curr_u16 = u16_vals[idx]
                                ev = {
                                    "iteration": i,
                                    "timestamp": ts,
                                    "python_address": reg_def["python_address"],
                                    "manual_address": reg_def["manual_address"],
                                    "register_name": reg_def["name"],
                                    "previous_u16": prev_u16,
                                    "previous_s16": to_signed_16(prev_u16),
                                    "previous_hex": f"0x{prev_u16:04X}",
                                    "current_u16": curr_u16,
                                    "current_s16": s16_vals[idx],
                                    "current_hex": hex_vals[idx],
                                    "snapshot_raw_registers": regs,
                                }
                                register_change_events.append(ev)
                                step_events.append(ev)

                    changed_summary = ",".join(changed_labels) if changed_labels else "-"
                    hex_summary = f"{hex_vals[0]} {hex_vals[1]} {hex_vals[2]}"
                    state_note = classify_display_state(r0_u16, r1_u16, r2_u16, changed_flags[0])

                    record.update(
                        {
                            "comm_status": "OK",
                            "measurement_number_40001": r0_u16,
                            "display_value_40002": r1_u16,
                            "gun_number_40003": r2_u16,
                            "raw_registers": regs,
                            "registers_detail": [
                                {
                                    "python_address": REGISTER_DEFINITIONS[idx]["python_address"],
                                    "manual_address": REGISTER_DEFINITIONS[idx]["manual_address"],
                                    "name": REGISTER_DEFINITIONS[idx]["name"],
                                    "unsigned_16": u16_vals[idx],
                                    "signed_16": s16_vals[idx],
                                    "hex": hex_vals[idx],
                                }
                                for idx in range(REG_COUNT)
                            ],
                            "changes": {
                                "any_changed": any(changed_flags),
                                "changed_registers": [int(lbl) for lbl in changed_labels],
                                "reg_40001_changed": changed_flags[0],
                                "reg_40002_changed": changed_flags[1],
                                "reg_40003_changed": changed_flags[2],
                            },
                            "display_state_note": state_note,
                        }
                    )

                    print(
                        f"{i:<5} | {ts:<23} | {r0_u16:<6} | {r1_u16:<6} | {r2_u16:<6} | "
                        f"{changed_summary:<21} | {hex_summary:<20} | OK"
                    )

                    for ev in step_events:
                        print(
                            f"\n[REGISTER CHANGE]\n"
                            f"Address {ev['python_address']} ({ev['manual_address']} - {ev['register_name']})\n"
                            f"Previous : {ev['previous_u16']} ({ev['previous_hex']}, signed={ev['previous_s16']})\n"
                            f"Current  : {ev['current_u16']} ({ev['current_hex']}, signed={ev['current_s16']})\n"
                            f"Timestamp: {ev['timestamp']}\n"
                        )

                    prev_regs_u16 = (r0_u16, r1_u16, r2_u16)
                    success_count += 1

                    csv_writer.writerow(
                        {
                            "iteration": i,
                            "timestamp_ms": ts,
                            "comm_status": "OK",
                            "reg_40001_u16": r0_u16,
                            "reg_40001_s16": r0_s16,
                            "reg_40001_hex": hex_vals[0],
                            "reg_40002_u16": r1_u16,
                            "reg_40002_s16": r1_s16,
                            "reg_40002_hex": hex_vals[1],
                            "reg_40003_u16": r2_u16,
                            "reg_40003_s16": r2_s16,
                            "reg_40003_hex": hex_vals[2],
                            "changed_40001": changed_flags[0],
                            "changed_40002": changed_flags[1],
                            "changed_40003": changed_flags[2],
                            "changed_summary": changed_summary,
                            "display_state_note": state_note,
                            "raw_registers": json.dumps(regs),
                            "error_message": "",
                        }
                    )
                    csv_file.flush()

            except Exception as exc:
                record["comm_status"] = "CLIENT_EXCEPTION"
                record["error_message"] = str(exc)
                fail_count += 1
                try:
                    client.close()
                except Exception:
                    pass
                print(
                    f"{i:<5} | {ts:<23} | {'-':<6} | {'-':<6} | {'-':<6} | "
                    f"{'-':<21} | {'-':<20} | CLIENT_EXCEPTION: {exc}"
                )

            if record["comm_status"] != "OK":
                csv_writer.writerow(
                    {
                        "iteration": i,
                        "timestamp_ms": ts,
                        "comm_status": record["comm_status"],
                        "reg_40001_u16": "",
                        "reg_40001_s16": "",
                        "reg_40001_hex": "",
                        "reg_40002_u16": "",
                        "reg_40002_s16": "",
                        "reg_40002_hex": "",
                        "reg_40003_u16": "",
                        "reg_40003_s16": "",
                        "reg_40003_hex": "",
                        "changed_40001": False,
                        "changed_40002": False,
                        "changed_40003": False,
                        "changed_summary": "-",
                        "display_state_note": "NONE",
                        "raw_registers": "",
                        "error_message": record["error_message"] or "",
                    }
                )
                csv_file.flush()

            all_records.append(record)

            if i < max_iterations:
                # Jaga cadence 1 detik yang presisi tanpa menghentikan polling
                target_next = run_start_mono + (i * POLL_INTERVAL_SEC)
                sleep_for = target_next - time.monotonic()
                if sleep_for > 0:
                    time.sleep(sleep_for)

    except KeyboardInterrupt:
        print("\n[!] Eksperimen dihentikan manual (Ctrl+C). Menyimpan seluruh log yang terkumpul...")

    finally:
        csv_file.close()
        client.close()
        end_ts = now_ms()
        actual_duration_sec = round(time.monotonic() - run_start_mono, 3)

        summary_payload = {
            "device_metadata": {
                "device_name": "Wireless Thermocouple Controller",
                "manual_reference": "无线测温仪.doc REV 4.0 (Page 7 History Mode)",
                "gateway_ip": GATEWAY_IP,
                "gateway_port": GATEWAY_PORT,
                "modbus_slave_id": SLAVE_ID,
                "serial_config": "9600/8/N/1",
                "pymodbus_version": "3.5.4",
                "registers_monitored": REGISTER_DEFINITIONS,
            },
            "polling_parameters": {
                "safety_mode": "STRICT_READ_ONLY_FC03",
                "function_code": 3,
                "start_address": START_ADDR,
                "register_count": REG_COUNT,
                "configured_duration_sec": DURATION_SEC,
                "poll_interval_sec": POLL_INTERVAL_SEC,
                "expected_polls": max_iterations,
                "timeout_sec": TIMEOUT_SEC,
            },
            "execution_summary": {
                "started_at": start_ts,
                "ended_at": end_ts,
                "actual_duration_sec": actual_duration_sec,
                "total_polls": len(all_records),
                "successful_polls": success_count,
                "failed_polls": fail_count,
                "total_register_change_events": len(register_change_events),
            },
            "register_change_events": register_change_events,
            "records": all_records,
        }
        save_json_snapshot(summary_payload, JSON_OUTPUT)

        print("-" * len(header))
        print("[+] Koneksi TCP ditutup dengan aman.")
        print(f"[+] Durasi Aktual               : {actual_duration_sec} detik")
        print(f"[+] Total Pembacaan             : {len(all_records)} (Sukses: {success_count}, Gagal: {fail_count})")
        print(f"[+] Kejadian Perubahan Register : {len(register_change_events)} perubahan")
        if register_change_events:
            print("\nRingkasan Perubahan Register:")
            for idx, ev in enumerate(register_change_events, start=1):
                print(
                    f"  {idx:>3}. [{ev['timestamp']}] Iter #{ev['iteration']} | "
                    f"Addr {ev['python_address']} ({ev['manual_address']}): "
                    f"{ev['previous_u16']} ({ev['previous_hex']}) -> {ev['current_u16']} ({ev['current_hex']}) | "
                    f"Raw: {ev['snapshot_raw_registers']}"
                )
        else:
            print("    (Tidak ada perubahan nilai pada register 40001, 40002, maupun 40003 selama pemantauan)")
        print(f"\n[+] File JSON tersimpan di      : {JSON_OUTPUT}")
        print(f"[+] File CSV tersimpan di       : {CSV_OUTPUT}")
        print("=" * 116)


if __name__ == "__main__":
    main()
