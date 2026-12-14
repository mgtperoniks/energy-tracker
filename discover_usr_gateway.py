from datetime import datetime
import platform
import socket
import subprocess
import sys
import time

GATEWAY_IP = "10.88.8.17"
TIMEOUT_SEC = 1.5
OUTPUT_FILE = "usr_gateway_discovery.txt"

TARGET_PORTS = [
    23, 26, 80, 443,
    502, 503,
    4001, 4002,
    4196, 5000, 5001,
    8000, 8080,
    8899, 9000,
    20108, 20109, 20110, 20111,
]


def check_icmp_ping(host: str) -> tuple[bool, str]:
    is_windows = platform.system().lower() == "windows"
    if is_windows:
        cmd = ["ping", "-n", "2", "-w", "1500", host]
    else:
        cmd = ["ping", "-c", "2", "-W", "2", host]

    try:
        proc = subprocess.run(cmd, capture_output=True, text=True, timeout=8)
        if proc.returncode == 0:
            return True, "ICMP Ping berhasil"
        return False, "ICMP Ping tidak merespons (tetap lanjut cek TCP)"
    except Exception as exc:
        return False, f"ICMP Ping gagal dijalankan ({exc})"


def check_tcp_port(host: str, port: int, timeout: float) -> tuple[bool, float | None]:
    start = time.monotonic()
    sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    sock.settimeout(timeout)
    try:
        sock.connect((host, port))
        elapsed_ms = round((time.monotonic() - start) * 1000, 2)
        return True, elapsed_ms
    except (socket.timeout, ConnectionRefusedError, OSError):
        return False, None
    finally:
        sock.close()


def main() -> int:
    checked_at = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    ping_ok, ping_note = check_icmp_ping(GATEWAY_IP)

    open_ports: list[tuple[int, float]] = []
    closed_ports: list[int] = []

    for port in TARGET_PORTS:
        is_open, rtt_ms = check_tcp_port(GATEWAY_IP, port, TIMEOUT_SEC)
        if is_open and rtt_ms is not None:
            open_ports.append((port, rtt_ms))
        else:
            closed_ports.append(port)

    if open_ports and not ping_ok:
        connectivity_status = f"AKTIF (TCP merespons, meskipun {ping_note})"
    elif open_ports and ping_ok:
        connectivity_status = "AKTIF (ICMP Ping & TCP merespons)"
    elif ping_ok:
        connectivity_status = "TERJANGKAU VIA PING (Belum ada port target yang terbuka)"
    else:
        connectivity_status = "TIDAK TERJANGKAU (ICMP Ping & seluruh port target gagal)"

    lines = [
        "============================================================",
        "USR TCP GATEWAY DISCOVERY REPORT",
        "============================================================",
        f"IP Address         : {GATEWAY_IP}",
        f"Waktu Pemeriksaan  : {checked_at}",
        f"Status Konektivitas: {connectivity_status}",
        "",
        "Daftar Port Terbuka:",
    ]

    if open_ports:
        for port, rtt in open_ports:
            lines.append(f"  - Port {port} : OPEN ({rtt} ms)")
    else:
        lines.append("  - Tidak ada port terbuka dari daftar target.")

    lines.append("")
    lines.append("Daftar Port Tertutup:")
    if closed_ports:
        lines.append("  " + ", ".join(str(p) for p in closed_ports))
    else:
        lines.append("  - Tidak ada")

    lines.extend([
        "",
        "Catatan Penting:",
        "  Port terbuka belum tentu merupakan port komunikasi serial gateway atau Modbus.",
        "  Verifikasi konfigurasi Work Mode (TCP Server) dan Local Port pada Web UI USR.",
        "============================================================",
    ])

    report = "\n".join(lines)
    print(report)

    try:
        with open(OUTPUT_FILE, "w", encoding="utf-8") as f:
            f.write(report + "\n")
        print(f"\n[OK] Hasil pemeriksaan disimpan ke: {OUTPUT_FILE}")
    except OSError as exc:
        print(f"\n[ERROR] Gagal menyimpan file {OUTPUT_FILE}: {exc}")
        return 1

    return 0 if (ping_ok or open_ports) else 1


if __name__ == "__main__":
    sys.exit(main())