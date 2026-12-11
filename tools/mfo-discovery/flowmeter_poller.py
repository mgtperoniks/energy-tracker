"""
MFO Flowmeter Poller (Phase 1 — Single-Run Raw Ingestion)
Target  : USR Gateway 10.88.8.17:502 | Slave ID: 1 | Framer: socket
PyModbus: 3.5.4 | Function Code: FC03 Read Holding Registers ONLY
Safety  : Strictly Read-Only. No scaling/decoding assumptions.
"""

import argparse
from datetime import datetime, timedelta, timezone
import inspect
import json
import logging
import os
from pathlib import Path
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.request import Request, urlopen

try:
    import fcntl
except ImportError:
    fcntl = None

from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusIOException
from pymodbus.pdu import ExceptionResponse


def get_modbus_socket_framer():
    """Return socket framer compatible with both PyModbus 3.5.x and 3.13.x."""
    try:
        from pymodbus.framer.socket_framer import ModbusSocketFramer
        return ModbusSocketFramer
    except ImportError:
        pass
    try:
        from pymodbus.framer import FramerType
        return FramerType.SOCKET
    except (ImportError, AttributeError):
        return None

# ============================================================
# CONFIGURATION
# ============================================================
BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent.parent
ENV_FILE = PROJECT_ROOT / ".env"
LOG_FILE = BASE_DIR / "flowmeter_poller.log"

GATEWAY_IP = "10.88.8.17"
GATEWAY_PORT = 502
SLAVE_ID = 1
MODBUS_TIMEOUT = 3.0
HTTP_TIMEOUT = 10.0
INTER_REG_DELAY = 0.5

LOCK_FILE = "/tmp/mfo_flowmeter.lock"
DEFAULT_API_URL = "http://127.0.0.1/energy-tracker/public/index.php/api/flowmeter/readings"
WIB_TZ = timezone(timedelta(hours=7))

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s | %(levelname)s | %(message)s",
    handlers=[
        logging.FileHandler(LOG_FILE, encoding="utf-8"),
        logging.StreamHandler(),
    ],
)
logger = logging.getLogger("flowmeter_poller")


def get_env_value(key: str) -> str | None:
    if key in os.environ and os.environ[key].strip():
        return os.environ[key].strip()
    if not ENV_FILE.exists():
        return None
    for line in ENV_FILE.read_text(encoding="utf-8-sig").splitlines():
        line = line.strip()
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip().strip('"').strip("'")
    return None


def acquire_lock():
    if fcntl is None:
        return None
    try:
        fh = open(LOCK_FILE, "w", encoding="utf-8")
        fcntl.lockf(fh, fcntl.LOCK_EX | fcntl.LOCK_NB)
        fh.write(str(os.getpid()))
        fh.flush()
        return fh
    except (IOError, OSError):
        logger.warning("Duplicate flowmeter_poller instance detected (%s). Exiting.", LOCK_FILE)
        sys.exit(0)


def release_lock(fh) -> None:
    if fh is None or fcntl is None:
        return
    try:
        fcntl.lockf(fh, fcntl.LOCK_UN)
        fh.close()
    except OSError:
        pass


def now_wib_iso() -> str:
    return datetime.now(WIB_TZ).isoformat(timespec="seconds")


def read_fc03(client: ModbusTcpClient, address: int, count: int) -> list[int]:
    params = inspect.signature(client.read_holding_registers).parameters
    if "device_id" in params:
        rr = client.read_holding_registers(address=address, count=count, device_id=SLAVE_ID)
    else:
        rr = client.read_holding_registers(address=address, count=count, slave=SLAVE_ID)

    if rr is None or isinstance(rr, ModbusIOException):
        raise TimeoutError(f"Timeout/no response at addr={address} count={count}: {rr}")
    if isinstance(rr, ExceptionResponse):
        raise RuntimeError(f"Modbus exception 0x{rr.exception_code:02X} at addr={address}")
    if rr.isError() or not hasattr(rr, "registers") or len(rr.registers) != count:
        raise RuntimeError(f"Invalid register response at addr={address}: {repr(rr)}")
    return [int(v) for v in rr.registers]


def poll_once(host: str, port: int) -> dict:
    recorded_at = now_wib_iso()
    framer_cls = get_modbus_socket_framer()
    if framer_cls is not None:
        client = ModbusTcpClient(
            host=host,
            port=port,
            timeout=MODBUS_TIMEOUT,
            framer=framer_cls,
        )
    else:
        client = ModbusTcpClient(
            host=host,
            port=port,
            timeout=MODBUS_TIMEOUT,
        )

    try:
        if not client.connect():
            msg = f"Gagal membuka koneksi TCP ke {host}:{port}"
            logger.error(msg)
            return {
                "recorded_at": recorded_at,
                "raw_registers_totalizer": None,
                "dosing_count": None,
                "communication_status": "CONNECTION_FAILED",
                "error_message": msg,
            }

        totalizer_regs = read_fc03(client, address=0, count=4)
        time.sleep(INTER_REG_DELAY)
        dosing_regs = read_fc03(client, address=24, count=1)

        totalizer_hex = [f"0x{v:04X}" for v in totalizer_regs]
        dosing_val = dosing_regs[0]

        logger.info(
            "MODBUS OK | totalizer_dec=%s | totalizer_hex=%s | dosing_count=%s (0x%04X)",
            totalizer_regs,
            totalizer_hex,
            dosing_val,
            dosing_val,
        )

        return {
            "recorded_at": recorded_at,
            "raw_registers_totalizer": totalizer_regs,
            "dosing_count": dosing_val,
            "communication_status": "OK",
            "error_message": None,
        }

    except TimeoutError as exc:
        logger.error("MODBUS TIMEOUT | %s", exc)
        return {
            "recorded_at": recorded_at,
            "raw_registers_totalizer": None,
            "dosing_count": None,
            "communication_status": "TIMEOUT",
            "error_message": str(exc),
        }
    except Exception as exc:
        logger.error("MODBUS ERROR | %s", exc)
        return {
            "recorded_at": recorded_at,
            "raw_registers_totalizer": None,
            "dosing_count": None,
            "communication_status": "MODBUS_ERROR",
            "error_message": str(exc),
        }
    finally:
        client.close()


def send_to_laravel(payload: dict, api_url: str, api_token: str) -> tuple[bool, int | None, str]:
    body = json.dumps(payload).encode("utf-8")
    req = Request(
        api_url,
        data=body,
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-Device-Token": api_token,
        },
        method="POST",
    )

    try:
        with urlopen(req, timeout=HTTP_TIMEOUT) as resp:
            resp_body = resp.read().decode("utf-8", errors="replace")
            logger.info("API HTTP %s | %s", resp.status, resp_body)
            return True, resp.status, resp_body
    except HTTPError as err:
        resp_body = err.read().decode("utf-8", errors="replace")
        logger.error("API HTTP %s | %s", err.code, resp_body[:500])
        return False, err.code, resp_body
    except (URLError, TimeoutError, OSError) as err:
        logger.error("API CONNECTION ERROR | %s", err)
        return False, None, str(err)


def main() -> int:
    parser = argparse.ArgumentParser(description="MFO Flowmeter Single-Run Poller (Phase 1)")
    parser.add_argument("--ip", default=GATEWAY_IP, help=f"Gateway IP (default: {GATEWAY_IP})")
    parser.add_argument("--port", type=int, default=GATEWAY_PORT, help=f"Gateway Port (default: {GATEWAY_PORT})")
    parser.add_argument("--api-url", default=None, help="Laravel API URL (overrides FLOWMETER_API_URL)")
    parser.add_argument("--no-send", action="store_true", help="Baca Modbus saja tanpa kirim ke API")
    args = parser.parse_args()

    lock_handle = acquire_lock()
    try:
        api_url = args.api_url or get_env_value("FLOWMETER_API_URL") or DEFAULT_API_URL
        logger.info("Flowmeter Poller (Single-Run) | Target=%s:%s | Slave=%s", args.ip, args.port, SLAVE_ID)
        payload = poll_once(args.ip, args.port)

        if args.no_send:
            logger.info("Mode --no-send aktif. Payload: %s", json.dumps(payload))
            return 0 if payload["communication_status"] == "OK" else 1

        token = get_env_value("FLOWMETER_API_TOKEN")
        if not token:
            logger.error("FLOWMETER_API_TOKEN belum diset di environment atau .env")
            return 2

        ok, _, _ = send_to_laravel(payload, api_url, token)
        return 0 if ok else 1
    finally:
        release_lock(lock_handle)


if __name__ == "__main__":
    sys.exit(main())
