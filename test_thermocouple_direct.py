import time
from datetime import datetime
from pymodbus.client import ModbusSerialClient

PORT = "COM7"
SLAVE_ID = 1
START_ADDRESS = 0
REGISTER_COUNT = 3

TEST_COUNT = 10
INTERVAL = 1

client = ModbusSerialClient(
    method="rtu",
    port=PORT,
    baudrate=9600,
    bytesize=8,
    parity="N",
    stopbits=1,
    timeout=3
)

success = 0
failed = 0

print("=" * 55)
print("THERMOCOUPLE - DIRECT RS485 TEST")
print("=" * 55)
print(f"Port       : {PORT}")
print(f"Slave ID   : {SLAVE_ID}")
print("Serial     : 9600 / 8N1")
print("Function   : FC03 - READ ONLY")
print(f"Polling    : {INTERVAL} second")
print(f"Test count : {TEST_COUNT}")
print("=" * 55)

try:
    if not client.connect():
        print("ERROR: Gagal membuka COM7")
        raise SystemExit(1)

    print("COM7 connected.")
    print("Mulai membaca register...\n")

    for i in range(1, TEST_COUNT + 1):
        timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        try:
            response = client.read_holding_registers(
                address=START_ADDRESS,
                count=REGISTER_COUNT,
                slave=SLAVE_ID
            )

            if response.isError():
                failed += 1
                print(f"[{timestamp}] #{i:02d} ERROR: {response}")

            else:
                success += 1
                values = response.registers

                print(
                    f"[{timestamp}] #{i:02d} OK "
                    f"REGISTERS={values}"
                )

        except Exception as e:
            failed += 1
            print(f"[{timestamp}] #{i:02d} EXCEPTION: {e}")

        if i < TEST_COUNT:
            time.sleep(INTERVAL)

finally:
    client.close()

print("\n" + "=" * 55)
print("TEST SUMMARY")
print("=" * 55)
print(f"Successful : {success}")
print(f"Failed     : {failed}")
print(f"Success %  : {success / TEST_COUNT * 100:.1f}%")
print("=" * 55)
