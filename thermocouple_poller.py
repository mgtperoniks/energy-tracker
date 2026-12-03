
import json
import logging
import os
import signal
import sys
import time

from datetime import datetime
from pathlib import Path
from urllib.request import Request, urlopen
from urllib.error import HTTPError, URLError

from pymodbus.client import ModbusTcpClient


# ============================================================
# PATHS
# ============================================================

BASE_DIR = Path(__file__).resolve().parent
ENV_FILE = BASE_DIR / ".env"
LOG_FILE = BASE_DIR / "thermocouple_poller.log"


# ============================================================
# ENVIRONMENT CONFIGURATION
# ============================================================

def load_env_file():
    """
    Load .env as fallback configuration.

    Environment variables provided by OS/systemd
    always have higher priority than values in .env.
    """

    if not ENV_FILE.exists():
        return

    for raw_line in ENV_FILE.read_text(
        encoding="utf-8-sig"
    ).splitlines():

        line = raw_line.strip()

        if not line or line.startswith("#"):
            continue

        if line.startswith("export "):
            line = line[7:].strip()

        if "=" not in line:
            continue

        key, value = line.split("=", 1)

        key = key.strip()
        value = value.strip()

        if not key:
            continue

        if (
            len(value) >= 2
            and value[0] == value[-1]
            and value[0] in ("'", '"')
        ):
            value = value[1:-1]

        os.environ.setdefault(key, value)


load_env_file()


def get_config(key, default=None):
    value = os.environ.get(key, default)

    if value is None:
        return None

    return value.strip()


# ============================================================
# MODBUS CONFIGURATION
# ============================================================

GATEWAY_IP = get_config(
    "THERMOCOUPLE_GATEWAY_IP",
    "10.88.8.16"
)

GATEWAY_PORT = int(
    get_config("THERMOCOUPLE_GATEWAY_PORT", "502")
)

SLAVE_ID = int(
    get_config("THERMOCOUPLE_SLAVE_ID", "1")
)

START_ADDRESS = int(
    get_config("THERMOCOUPLE_START_ADDRESS", "0")
)

REGISTER_COUNT = 3

MODBUS_TIMEOUT = float(
    get_config("THERMOCOUPLE_MODBUS_TIMEOUT", "3")
)


# ============================================================
# POLLING CONFIGURATION
# ============================================================

POLL_INTERVAL = float(
    get_config("THERMOCOUPLE_POLL_INTERVAL", "5")
)

TEMP_MIN = int(
    get_config("THERMOCOUPLE_TEMP_MIN", "1500")
)

TEMP_MAX = int(
    get_config("THERMOCOUPLE_TEMP_MAX", "1800")
)


# ============================================================
# API CONFIGURATION
# ============================================================

API_URL = get_config("THERMOCOUPLE_API_URL")

API_TOKEN = get_config("THERMOCOUPLE_API_TOKEN")

HTTP_TIMEOUT = float(
    get_config("THERMOCOUPLE_HTTP_TIMEOUT", "10")
)


# ============================================================
# VALIDATE CONFIGURATION
# ============================================================

if not API_TOKEN:
    raise RuntimeError(
        "THERMOCOUPLE_API_TOKEN belum dikonfigurasi."
    )

if not API_URL:
    raise RuntimeError(
        "THERMOCOUPLE_API_URL belum dikonfigurasi."
    )

if not API_URL.startswith(("http://", "https://")):
    raise RuntimeError(
        "THERMOCOUPLE_API_URL harus menggunakan HTTP atau HTTPS."
    )

if not 1 <= SLAVE_ID <= 247:
    raise RuntimeError("Slave ID harus berada pada rentang 1-247.")

if REGISTER_COUNT != 3:
    raise RuntimeError("Register count harus 3.")

if POLL_INTERVAL <= 0:
    raise RuntimeError("Polling interval harus lebih besar dari 0.")

if TEMP_MIN > TEMP_MAX:
    raise RuntimeError("Batas suhu minimum melebihi batas maksimum.")


# ============================================================
# LOGGING
# ============================================================

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s | %(levelname)s | %(message)s",
    handlers=[
        logging.FileHandler(
            LOG_FILE,
            encoding="utf-8"
        ),
        logging.StreamHandler(sys.stdout)
    ]
)

logger = logging.getLogger("thermocouple_poller")


# ============================================================
# MODBUS CLIENT
# ============================================================

client = ModbusTcpClient(
    GATEWAY_IP,
    port=GATEWAY_PORT,
    timeout=MODBUS_TIMEOUT
)


def connect_modbus():
    """
    Establish Modbus TCP connection when disconnected.
    """

    if client.connected:
        return True

    logger.info(
        "Menghubungkan ke Modbus gateway %s:%s ...",
        GATEWAY_IP,
        GATEWAY_PORT
    )

    connected = client.connect()

    if not connected:
        raise ConnectionError(
            "Tidak dapat terhubung ke Modbus gateway."
        )

    logger.info("Modbus connection established.")

    return True


def read_registers():
    """
    Read three holding registers:

    R0 = measurement_number
    R1 = temperature_raw
    R2 = gun_number
    """

    connect_modbus()

    response = client.read_holding_registers(
        address=START_ADDRESS,
        count=REGISTER_COUNT,
        slave=SLAVE_ID
    )

    if response.isError():
        raise RuntimeError(
            f"Modbus returned an error: {response}"
        )

    if not hasattr(response, "registers"):
        raise RuntimeError(
            "Modbus response does not contain registers."
        )

    if len(response.registers) != REGISTER_COUNT:
        raise RuntimeError(
            "Jumlah register yang diterima tidak sesuai."
        )

    return response.registers


# ============================================================
# API CLIENT
# ============================================================

def send_to_laravel(
    measurement_number,
    temperature_raw,
    gun_number
):
    """
    Send measurement to Laravel API.
    """

    normalized_gun_number = (
        gun_number
        if 1 <= gun_number <= 9998
        else None
    )

    payload = {
        "measurement_number": measurement_number,
        "temperature_raw": temperature_raw,
        "gun_number": normalized_gun_number,
        "measured_at": datetime.now().astimezone().isoformat(
            timespec="seconds"
        )
    }

    body = json.dumps(payload).encode("utf-8")

    request = Request(
        API_URL,
        data=body,
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-Device-Token": API_TOKEN
        },
        method="POST"
    )

    try:
        with urlopen(
            request,
            timeout=HTTP_TIMEOUT
        ) as response:

            response_body = response.read().decode("utf-8")

            result = json.loads(response_body)

            if not isinstance(result, dict):
                raise ValueError(
                    "API response bukan JSON object."
                )

            status = result.get("status", "unknown")

            if response.status in (200, 201):
                logger.info(
                    "API HTTP %s | status=%s | "
                    "measurement=%s | temperature=%s | gun=%s",
                    response.status,
                    status,
                    measurement_number,
                    temperature_raw,
                    normalized_gun_number
                )

                return True

            logger.error(
                "API HTTP %s | status=%s",
                response.status,
                status
            )

            return False

    except HTTPError as error:

        response_body = error.read().decode(
            "utf-8",
            errors="replace"
        )

        logger.error(
            "API HTTP ERROR %s | %s",
            error.code,
            response_body[:1000]
        )

        return False

    except (URLError, TimeoutError, OSError) as error:

        logger.error(
            "API connection error: %s",
            error
        )

        return False

    except (ValueError, json.JSONDecodeError) as error:

        logger.error(
            "API response tidak valid: %s",
            error
        )

        return False


# ============================================================
# MEASUREMENT VALIDATION
# ============================================================

def process_measurement(registers):
    measurement_number = registers[0]
    temperature_raw = registers[1]
    gun_number = registers[2]

    logger.info(
        "MODBUS | measurement=%s | temperature=%s | gun=%s",
        measurement_number,
        temperature_raw,
        gun_number
    )

    if not 1 <= measurement_number <= 255:

        logger.warning(
            "FILTERED | measurement_number di luar batas: %s",
            measurement_number
        )

        return

    if not TEMP_MIN <= temperature_raw <= TEMP_MAX:

        logger.info(
            "FILTERED | suhu %s di luar rentang %s-%s",
            temperature_raw,
            TEMP_MIN,
            TEMP_MAX
        )

        return

    send_to_laravel(
        measurement_number,
        temperature_raw,
        gun_number
    )


# ============================================================
# SHUTDOWN HANDLING
# ============================================================

running = True


def handle_shutdown(signum, frame):
    global running

    logger.info(
        "Shutdown signal diterima: %s",
        signum
    )

    running = False


signal.signal(signal.SIGINT, handle_shutdown)

if hasattr(signal, "SIGTERM"):
    signal.signal(signal.SIGTERM, handle_shutdown)


# ============================================================
# MAIN LOOP
# ============================================================

def main():

    logger.info("=" * 60)
    logger.info("THERMOCOUPLE POLLER STARTED")
    logger.info("=" * 60)

    logger.info(
        "Gateway: %s:%s | Slave ID: %s",
        GATEWAY_IP,
        GATEWAY_PORT,
        SLAVE_ID
    )

    logger.info(
        "Register: %s-%s",
        START_ADDRESS,
        START_ADDRESS + REGISTER_COUNT - 1
    )

    logger.info(
        "Polling interval: %s seconds",
        POLL_INTERVAL
    )

    logger.info(
        "Temperature filter: %s-%s",
        TEMP_MIN,
        TEMP_MAX
    )

    logger.info(
        "API endpoint: %s",
        API_URL
    )

    logger.info(
        "Log file: %s",
        LOG_FILE
    )

    try:

        while running:

            cycle_start = time.monotonic()

            try:

                registers = read_registers()

                process_measurement(registers)

            except Exception as error:

                logger.exception(
                    "Kesalahan pada siklus polling: %s",
                    error
                )

                # Close stale connection.
                # Next cycle will reconnect automatically.
                client.close()

            elapsed = time.monotonic() - cycle_start

            sleep_time = max(
                0,
                POLL_INTERVAL - elapsed
            )

            if running and sleep_time > 0:
                time.sleep(sleep_time)

    finally:

        client.close()

        logger.info(
            "Modbus connection closed."
        )

        logger.info(
            "THERMOCOUPLE POLLER STOPPED"
        )


# ============================================================
# ENTRY POINT
# ============================================================

if __name__ == "__main__":

    try:
        main()

    except Exception:

        logger.exception(
            "Fatal error pada Thermocouple Poller."
        )

        sys.exit(1)
