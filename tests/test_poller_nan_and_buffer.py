import unittest
import math
import json
import os
import tempfile
import shutil
from modbus_poller import sanitize_float, safe_round, process_buffer

class TestModbusPollerSanitization(unittest.TestCase):
    def test_sanitize_float_normal(self):
        self.assertEqual(sanitize_float(123.456), 123.456)
        self.assertEqual(sanitize_float(0.0), 0.0)
        self.assertEqual(sanitize_float(-50.5), -50.5)

    def test_sanitize_float_none_and_nan(self):
        self.assertIsNone(sanitize_float(None))
        self.assertIsNone(sanitize_float(float('nan')))
        self.assertIsNone(sanitize_float(float('inf')))
        self.assertIsNone(sanitize_float(float('-inf')))

    def test_safe_round_normal(self):
        self.assertEqual(safe_round(123.4567, 3), 123.457)
        self.assertEqual(safe_round(0.0, 1), 0.0)
        self.assertEqual(safe_round(-45.6789, 2), -45.68)

    def test_safe_round_nan_and_none(self):
        # Must not raise TypeError: type NoneType doesn't define __round__ method
        self.assertIsNone(safe_round(None, 3))
        self.assertIsNone(safe_round(float('nan'), 3))
        self.assertIsNone(safe_round(float('inf'), 2))
        self.assertIsNone(safe_round(float('-inf'), 1))

class TestBufferResilience(unittest.TestCase):
    def setUp(self):
        self.test_dir = tempfile.mkdtemp()

    def tearDown(self):
        shutil.rmtree(self.test_dir, ignore_errors=True)

    def test_corrupt_file_quarantine_logic(self):
        corrupt_file = os.path.join(self.test_dir, "failed_corrupt.json")
        with open(corrupt_file, 'w') as f:
            # Trailing garbage like production failed_20260530_033625.json
            f.write('{"slave_id": 3, "kwh_total": 100.5}3}')
        
        valid_file = os.path.join(self.test_dir, "failed_valid.json")
        with open(valid_file, 'w') as f:
            json.dump({"slave_id": 3, "kwh_total": 101.0, "recorded_at": "2026-08-30 12:00:00"}, f)

        # Verify that parsing corrupt_file raises JSONDecodeError and can be quarantined
        corrupt_dir = os.path.join(self.test_dir, "corrupt")
        os.makedirs(corrupt_dir, exist_ok=True)

        try:
            with open(corrupt_file, 'r') as f:
                json.load(f)
        except json.JSONDecodeError:
            os.rename(corrupt_file, os.path.join(corrupt_dir, os.path.basename(corrupt_file)))

        self.assertFalse(os.path.exists(corrupt_file))
        self.assertTrue(os.path.exists(os.path.join(corrupt_dir, "failed_corrupt.json")))

        # Valid file should now parse without error
        with open(valid_file, 'r') as f:
            data = json.load(f)
        self.assertEqual(data["slave_id"], 3)
        self.assertEqual(data["recorded_at"], "2026-08-30 12:00:00")

if __name__ == '__main__':
    unittest.main()
