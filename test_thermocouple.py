"""
Eksperimen Modbus FC03: Pembacaan Bertahap Thermocouple Controller
Target: 10.88.8.16:502 | Slave ID: 1 | FC03 (Read Holding Registers)
PyModbus Version: 3.5.4
Metode: Strict READ-ONLY
"""

import time
import json
import struct
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusIOException
from pymodbus.pdu import ExceptionResponse

GATEWAY_IP = "10.88.8.16"
GATEWAY_PORT = 502
SLAVE_ID = 1
TIMEOUT_SEC = 3.0
RAW_OUTPUT_FILE = "thermocouple_raw_response.json"

def process_registers(step_name, addr, count, rr, collected_results):
    print("\n" + "=" * 65)
    print(f"[{step_name}] FC03 -> Start Address: {addr}, Count: {count}")
    print("=" * 65)

    if rr is None:
        print("[-] GAGAL: Tidak menerima respons dari perangkat.")
        return False

    if isinstance(rr, ExceptionResponse):
        print(f"[-] Modbus Exception Response Diterima dari Slave {SLAVE_ID}:")
        print(f"    - Function Code  : {rr.function_code}")
        print(f"    - Exception Code : {rr.exception_code}")
        if rr.exception_code == 2:
            print("    - Arti: 02 (Illegal Data Address) - Rentang register ini tidak valid/didukung.")
        elif rr.exception_code == 3:
            print("    - Arti: 03 (Illegal Data Value) - Jumlah count melebihi batas yang diizinkan.")
        print("[!] Pengujian dihentikan pada tahap ini sesuai aturan keselamatan.")
        return False

    if isinstance(rr, ModbusIOException):
        print(f"[-] Modbus I/O Error (Timeout): {rr}")
        print("[!] Perangkat tidak merespons pada rentang ini. Pengujian dihentikan.")
        return False

    if rr.isError():
        print(f"[-] Modbus Error: {rr}")
        return False

    if hasattr(rr, 'registers') and rr.registers is not None:
        regs = rr.registers
        print(f"[+] BERHASIL: Menerima {len(regs)} register dari Slave {SLAVE_ID}.")
        print(f"    Raw Response: {repr(rr)}")
        print("-" * 65)
        print(f"{'Address':<10} | {'Unsigned':<10} | {'Signed':<10} | {'Hex':<10} | {'Binary':<18}")
        print("-" * 65)

        step_data = {
            "step": step_name,
            "start_address": addr,
            "count": count,
            "raw_registers": regs,
            "details": []
        }

        for idx, val in enumerate(regs):
            reg_addr = addr + idx
            val_u16 = val & 0xFFFF
            val_s16 = struct.unpack('>h', struct.pack('>H', val_u16))[0]
            val_hex = f"0x{val_u16:04X}"
            val_bin = f"0b{val_u16:016b}"

            print(f"{reg_addr:<10} | {val_u16:<10} | {val_s16:<10} | {val_hex:<10} | {val_bin:<18}")

            step_data["details"].append({
                "address": reg_addr,
                "unsigned_16": val_u16,
                "signed_16": val_s16,
                "hex": val_hex,
                "binary": val_bin
            })

        print("-" * 65)
        print("[!] CATATAN ANALISIS: Nilai register di atas adalah data mentah eksplorasi.")
        print("    Jangan menyimpulkan sebagai nilai suhu sebelum mencocokkan dengan dokumentasi pabrik.")
        
        collected_results.append(step_data)
        return True
    else:
        print(f"[-] Respons tidak memiliki atribut registers: {repr(rr)}")
        return False

def run_experiment():
    print("=" * 65)
    print("EKSPERIMEN FC03 BERTAHAP: THERMOCOUPLE CONTROLLER")
    print("=" * 65)
    print(f"Gateway : {GATEWAY_IP}:{GATEWAY_PORT} | Slave ID: {SLAVE_ID}")
    print(f"Metode  : FC03 (Read Holding Registers)")
    print("=" * 65)

    client = ModbusTcpClient(GATEWAY_IP, port=GATEWAY_PORT, timeout=TIMEOUT_SEC)
    if not client.connect():
        print("[-] GAGAL: Tidak dapat membuka socket TCP ke gateway USR.")
        return

    print("[+] Socket TCP terhubung ke USR.")
    collected_results = []

    try:
        # TAHAP 1: Address 0, Count 3
        print("\n>>> Menjalankan Tahap 1: Address 0, Count 3...")
        rr_step1 = client.read_holding_registers(address=0, count=3, slave=SLAVE_ID)
        success_step1 = process_registers("TAHAP 1", 0, 3, rr_step1, collected_results)

        if not success_step1:
            print("\n[!] Tahap 1 tidak berhasil. Pengujian Tahap 2 TIDAK dijalankan.")
            return

        # Jeda 0.5 detik agar bus RS485 tenang sebelum request berikutnya
        time.sleep(0.5)

        # TAHAP 2: Address 0, Count 5 (Hanya jika Tahap 1 sukses)
        print("\n>>> Menjalankan Tahap 2: Address 0, Count 5...")
        rr_step2 = client.read_holding_registers(address=0, count=5, slave=SLAVE_ID)
        success_step2 = process_registers("TAHAP 2", 0, 5, rr_step2, collected_results)

        if not success_step2:
            print("\n[!] Tahap 2 tidak berhasil. Pengujian dihentikan.")
            return

        print("\n[+] Seluruh tahap pengujian FC03 berhasil diselesaikan.")

    except Exception as e:
        print(f"\n[-] Exception tidak terduga: {e}")
    finally:
        client.close()
        print("\n[+] Koneksi TCP ke USR ditutup dengan aman.")
        
        # Simpan raw response ke file JSON untuk audit
        if collected_results:
            try:
                with open(RAW_OUTPUT_FILE, 'w') as f:
                    json.dump(collected_results, f, indent=2)
                print(f"[+] Raw response berhasil disimpan ke file: {RAW_OUTPUT_FILE}")
            except Exception as save_err:
                print(f"[-] Gagal menyimpan raw response: {save_err}")

if __name__ == "__main__":
    run_experiment()
