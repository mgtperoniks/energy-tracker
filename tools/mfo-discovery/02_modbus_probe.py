"""
MFO Flowmeter Discovery — Step 02: Read-Only Modbus Connectivity & Probe Tool
Location : C:\\laragon\\www\\Energy-Tracker\\tools\\mfo-discovery\\02_modbus_probe.py
Target   : USR Gateway 10.88.8.17:502
PyModbus : 3.5.4 (uses `slave=` parameter; `unit=` was deprecated/removed in 3.x)
Safety   : STRICT READ-ONLY. No writes, no Slave ID scan, explicit allowlist & parameters.
"""

import argparse
from datetime import datetime
from pathlib import Path
import socket
import sys
import time

from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusIOException
from pymodbus.framer.rtu_framer import ModbusRtuFramer
from pymodbus.framer.socket_framer import ModbusSocketFramer
from pymodbus.pdu import ExceptionResponse

# ============================================================
# KONFIGURASI KEAMANAN & GATEWAY
# ============================================================
GATEWAY_IP = "10.88.8.17"
GATEWAY_PORT = 502
DEFAULT_TIMEOUT = 3.0
MAX_TIMEOUT = 5.0
PRE_REQUEST_DELAY_SEC = 0.3

# Slave ID yang sudah dipakai perangkat aktif pada gateway 10.88.8.17
BLOCKED_SLAVE_IDS = {6, 11, 13}

# Allowlist Slave ID yang diizinkan untuk diuji (harus tetap dikonfirmasi via --confirm-slave)
ALLOWED_SLAVE_IDS = {1, 58}

LOG_DIR = Path(__file__).resolve().parent


def test_tcp_socket(host: str, port: int, timeout: float) -> tuple[bool, float | None, str]:
    """Pengujian koneksi TCP murni tanpa mengirim frame Modbus."""
    start = time.monotonic()
    sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    sock.settimeout(timeout)
    try:
        sock.connect((host, port))
        rtt_ms = round((time.monotonic() - start) * 1000, 2)
        return True, rtt_ms, "TCP connection successful"
    except socket.timeout:
        return False, None, f"Timeout / no response setelah {timeout}s"
    except ConnectionRefusedError:
        return False, None, f"Connection refused pada port {port}"
    except OSError as exc:
        return False, None, f"TCP error: {exc}"
    finally:
        sock.close()


def probe_modbus_readonly(
    host: str,
    port: int,
    slave_id: int,
    fc: int,
    address: int,
    count: int,
    timeout: float,
    framer_name: str,
) -> tuple[str, bool, str]:
    """
    Mengirim tepat SATU permintaan FC03 atau FC04 read-only ke Slave ID target.
    Mengembalikan (status_category, data_read_ok, detail_message).
    """
    framer = ModbusRtuFramer if framer_name == "rtu" else ModbusSocketFramer
    client = ModbusTcpClient(host=host, port=port, timeout=timeout, framer=framer)

    try:
        if not client.connect():
            return "TIMEOUT_OR_NO_RESPONSE", False, "ModbusTcpClient gagal membuka koneksi TCP."

        # Jeda singkat agar tidak bertabrakan dengan siklus polling perangkat lain di bus RS485
        time.sleep(PRE_REQUEST_DELAY_SEC)

        if fc == 3:
            rr = client.read_holding_registers(address=address, count=count, slave=slave_id)
        else:
            rr = client.read_input_registers(address=address, count=count, slave=slave_id)

        if rr is None or isinstance(rr, ModbusIOException):
            return "TIMEOUT_OR_NO_RESPONSE", False, f"Timeout / no response: {rr}"

        if isinstance(rr, ExceptionResponse):
            return (
                "MODBUS_EXCEPTION_RESPONSE",
                False,
                f"Modbus exception response (Exception Code: 0x{rr.exception_code:02X}). "
                "Data tidak terbaca; periksa alamat register / FC pada manual controller.",
            )

        if rr.isError() or not hasattr(rr, "registers") or rr.registers is None or len(rr.registers) != count:
            return "INVALID_REGISTER_RESPONSE", False, f"Invalid register response: {repr(rr)}"

        regs = [int(v) for v in rr.registers]
        return "MODBUS_RESPONSE_SUCCESSFUL", True, f"Modbus response successful | Registers: {regs}"

    except Exception as exc:
        return "TIMEOUT_OR_NO_RESPONSE", False, f"Exception saat probe Modbus: {exc}"
    finally:
        client.close()


def main() -> int:
    parser = argparse.ArgumentParser(description="MFO Flowmeter Read-Only Modbus Probe (pymodbus 3.5.4)")
    parser.add_argument(
        "--mode",
        choices=["connectivity", "probe"],
        default="connectivity",
        help="connectivity = cek TCP saja (tanpa frame Modbus); probe = 1x baca FC03/FC04",
    )
    parser.add_argument("--ip", default=GATEWAY_IP, help=f"IP Gateway (default: {GATEWAY_IP})")
    parser.add_argument("--port", type=int, default=GATEWAY_PORT, help=f"TCP Port (default: {GATEWAY_PORT})")
    parser.add_argument("--timeout", type=float, default=DEFAULT_TIMEOUT, help=f"Timeout 0.5..{MAX_TIMEOUT}s")
    parser.add_argument("--slave", type=int, default=None, help="Slave ID target (1..247, wajib saat probe)")
    parser.add_argument("--confirm-slave", action="store_true", help="Konfirmasi eksplisit bahwa Slave ID aman diuji")
    parser.add_argument("--fc", type=int, choices=[3, 4], default=None, help="Function Code: 3 atau 4 (wajib saat probe)")
    parser.add_argument("--address", type=int, default=None, help="Register address 0..65535 (wajib saat probe)")
    parser.add_argument("--count", type=int, default=1, help="Jumlah register 1..10 (default: 1)")
    parser.add_argument(
        "--framer",
        choices=["socket", "rtu"],
        default=None,
        help="Framing eksplisit saat probe: socket (Modbus TCP) atau rtu (RTU over TCP)",
    )
    args = parser.parse_args()

    if not (0.5 <= args.timeout <= MAX_TIMEOUT):
        print(f"[VALIDATION ERROR] Timeout harus antara 0.5 dan {MAX_TIMEOUT} detik.")
        return 2

    if args.mode == "probe":
        if args.slave is None or not (1 <= args.slave <= 247):
            print("[VALIDATION ERROR] --slave wajib diisi (1..247) pada mode probe.")
            return 2
        if args.slave in BLOCKED_SLAVE_IDS:
            print(f"[BLOCKED] Slave ID {args.slave} digunakan perangkat aktif lain {sorted(BLOCKED_SLAVE_IDS)}.")
            return 2
        if args.slave not in ALLOWED_SLAVE_IDS:
            print(f"[BLOCKED] Slave ID {args.slave} tidak ada dalam allowlist {sorted(ALLOWED_SLAVE_IDS)}.")
            return 2
        if not args.confirm_slave:
            print("[VALIDATION ERROR] Tambahkan --confirm-slave untuk mengonfirmasi pengujian Slave ID tersebut.")
            return 2
        if args.fc not in (3, 4):
            print("[VALIDATION ERROR] --fc wajib diisi (3 atau 4) pada mode probe.")
            return 2
        if args.address is None or not (0 <= args.address <= 65535):
            print("[VALIDATION ERROR] --address wajib diisi secara eksplisit (0..65535) pada mode probe.")
            return 2
        if not (1 <= args.count <= 10):
            print("[VALIDATION ERROR] --count harus antara 1 dan 10.")
            return 2
        if args.framer not in ("socket", "rtu"):
            print("[VALIDATION ERROR] --framer wajib dipilih eksplisit: 'socket' atau 'rtu'.")
            return 2

    ts = datetime.now().strftime("%Y%m%d_%H%M%S")
    log_path = LOG_DIR / f"02_modbus_probe_{ts}.txt"
    lines: list[str] = []

    def out(msg: str = "") -> None:
        print(msg)
        lines.append(msg)

    out("============================================================")
    out("MFO FLOWMETER — READ-ONLY MODBUS PROBE (STEP 02)")
    out("============================================================")
    out(f"Timestamp : {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    out(f"Mode      : {args.mode.upper()}")
    out(f"Target    : {args.ip}:{args.port} | Timeout: {args.timeout}s")
    if args.mode == "probe":
        out(f"Modbus    : Slave={args.slave} | FC0{args.fc} | Addr={args.address} | Count={args.count} | Framer={args.framer}")
    out("")

    out("[1] TCP CONNECTIVITY CHECK")
    tcp_ok, rtt_ms, tcp_msg = test_tcp_socket(args.ip, args.port, args.timeout)
    if tcp_ok:
        out(f"Result : TCP_CONNECTION_SUCCESSFUL ({tcp_msg}, RTT={rtt_ms} ms)")
    else:
        out(f"Result : TCP_CONNECTION_FAILED ({tcp_msg})")
    out("")

    overall_ok = tcp_ok
    if args.mode == "probe":
        out("[2] READ-ONLY MODBUS PROBE")
        if not tcp_ok:
            out("Result : SKIPPED (TCP connection failed)")
            overall_ok = False
        else:
            category, mb_ok, mb_msg = probe_modbus_readonly(
                args.ip, args.port, args.slave, args.fc, args.address, args.count, args.timeout, args.framer
            )
            out(f"Result : {category} -> {mb_msg}")
            overall_ok = mb_ok
        out("")

    log_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"[LOG] Tersimpan di: {log_path}")
    return 0 if overall_ok else 1


if __name__ == "__main__":
    sys.exit(main())
