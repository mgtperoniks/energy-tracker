
"""
THERMOCOUPLE COLLECTOR v0.1
Direct USB-RS485 Monitoring

Interface : COM7
Protocol  : Modbus RTU
Slave ID  : 1
Function  : FC03 READ ONLY
Registers : 0, 1, 2
Interval  : 10 seconds

Outputs:
- thermocouple_events.csv
- thermocouple_collector.log
- thermocouple_state.json

STRICT READ-ONLY.
"""

import csv
import json
import time
import logging
import os

from datetime import datetime
from pymodbus.client import ModbusSerialClient

# ==================================================
# CONFIGURATION
# ==================================================

PORT = "COM7"
SLAVE_ID = 1

BAUDRATE = 9600
TIMEOUT = 3

START_ADDRESS = 0
REGISTER_COUNT = 3

POLL_INTERVAL = 10
RECONNECT_INTERVAL = 5

CSV_FILE = "thermocouple_events.csv"
LOG_FILE = "thermocouple_collector.log"
STATE_FILE = "thermocouple_state.json"

# ==================================================
# LOGGING
# ==================================================

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s | %(levelname)s | %(message)s",
    handlers=[
        logging.FileHandler(LOG_FILE, encoding="utf-8"),
        logging.StreamHandler()
    ]
)

# ==================================================
# STATE MANAGEMENT
# ==================================================

def load_state():

    if not os.path.exists(STATE_FILE):
        return None

    try:
        with open(STATE_FILE, "r", encoding="utf-8") as f:
            return json.load(f)

    except Exception as exc:
        logging.error(f"State file error: {exc}")
        return None


def save_state(registers):

    state = {
        "measurement_number": registers[0],
        "display_value": registers[1],
        "gun_number": registers[2],
        "updated_at": datetime.now().isoformat()
    }

    temp_file = STATE_FILE + ".tmp"

    with open(temp_file, "w", encoding="utf-8") as f:
        json.dump(state, f, indent=2)

    os.replace(temp_file, STATE_FILE)


# ==================================================
# CSV
# ==================================================

CSV_FIELDS = [
    "timestamp",
    "measurement_number",
    "temperature_raw",
    "gun_number",
    "previous_measurement_number",
    "previous_temperature_raw",
    "event_type"
]


def initialize_csv():

    if not os.path.exists(CSV_FILE):
        with open(
            CSV_FILE, "w",
            newline="", encoding="utf-8-sig"
        ) as f:

            writer = csv.DictWriter(
                f, fieldnames=CSV_FIELDS
            )
            writer.writeheader()


def save_event(registers, previous, event_type):

    r0, r1, r2 = registers

    row = {
        "timestamp": datetime.now().isoformat(),
        "measurement_number": r0,
        "temperature_raw": r1,
        "gun_number": r2,
        "previous_measurement_number": (
            previous[0] if previous else ""
        ),
        "previous_temperature_raw": (
            previous[1] if previous else ""
        ),
        "event_type": event_type
    }

    with open(
        CSV_FILE, "a",
        newline="", encoding="utf-8-sig"
    ) as f:

        writer = csv.DictWriter(
            f, fieldnames=CSV_FIELDS
        )
        writer.writerow(row)

    logging.info(
        f"NEW EVENT | Measurement={r0} | "
        f"Temperature={r1} | Gun={r2} | "
        f"Type={event_type}"
    )


# ==================================================
# MODBUS CLIENT
# ==================================================

def create_client():

    return ModbusSerialClient(
        method="rtu",
        port=PORT,
        baudrate=BAUDRATE,
        bytesize=8,
        parity="N",
        stopbits=1,
        timeout=TIMEOUT
    )


def read_registers(client):

    response = client.read_holding_registers(
        address=START_ADDRESS,
        count=REGISTER_COUNT,
        slave=SLAVE_ID
    )

    if response is None or response.isError():
        raise RuntimeError(f"Modbus error: {response}")

    if len(response.registers) != REGISTER_COUNT:
        raise RuntimeError("Invalid register count")

    return [int(x) for x in response.registers]


# ==================================================
# MAIN COLLECTOR
# ==================================================

def main():

    initialize_csv()

    previous = load_state()

    logging.info("=" * 60)
    logging.info("THERMOCOUPLE COLLECTOR v0.1 STARTED")
    logging.info(f"Port: {PORT}")
    logging.info(f"Slave ID: {SLAVE_ID}")
    logging.info(f"Polling: {POLL_INTERVAL} seconds")
    logging.info("Mode: STRICT READ-ONLY")
    logging.info("=" * 60)

    if previous:
        logging.info(
            f"Previous state loaded: {previous}"
        )
    else:
        logging.info(
            "No previous state. Waiting for baseline."
        )

    client = None

    try:

        while True:

            try:

                if client is None or not client.connected:

                    if client:
                        client.close()

                    client = create_client()

                    logging.info(
                        f"Connecting to {PORT}..."
                    )

                    if not client.connect():
                        raise ConnectionError(
                            "Unable to connect COM port"
                        )

                    logging.info("COM connected.")

                registers = read_registers(client)

                r0, r1, r2 = registers

                logging.info(
                    f"READ OK | REG={registers}"
                )

                # Ignore clock / invalid display state
                if r1 in (0, 9999) or r2 in (0, 9999):

                    logging.info(
                        "Non-measurement display state. Ignored."
                    )

                    time.sleep(POLL_INTERVAL)
                    continue

                if previous is None:

                    save_state(registers)
                    previous = {
                        "measurement_number": r0,
                        "display_value": r1,
                        "gun_number": r2
                    }

                    logging.info(
                        "BASELINE INITIALIZED. No event saved."
                    )

                else:

                    old_number = previous.get(
                        "measurement_number"
                    )

                    old_temperature = previous.get(
                        "display_value"
                    )

                    old_gun = previous.get(
                        "gun_number"
                    )

                    old_registers = [
                        old_number,
                        old_temperature,
                        old_gun
                    ]

                    if registers != old_registers:

                        if (
                            r0 != old_number
                            or r1 != old_temperature
                        ):

                            if r0 != old_number:
                                event_type = "NEW_MEASUREMENT"
                            else:
                                event_type = "VALUE_CHANGED"

                            save_event(
                                registers,
                                old_registers,
                                event_type
                            )

                        save_state(registers)

                        previous = {
                            "measurement_number": r0,
                            "display_value": r1,
                            "gun_number": r2
                        }

                time.sleep(POLL_INTERVAL)

            except KeyboardInterrupt:
                raise

            except Exception as exc:

                logging.error(
                    f"COLLECTOR ERROR: {exc}"
                )

                if client:
                    client.close()
                    client = None

                logging.info(
                    f"Retrying in {RECONNECT_INTERVAL} seconds..."
                )

                time.sleep(RECONNECT_INTERVAL)

    except KeyboardInterrupt:

        logging.info(
            "Collector stopped by user."
        )

    finally:

        if client:
            client.close()

        logging.info(
            "Thermocouple Collector stopped safely."
        )


if __name__ == "__main__":
    main()
