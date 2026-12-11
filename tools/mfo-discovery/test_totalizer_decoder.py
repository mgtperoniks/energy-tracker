"""
MFO Flowmeter — Offline Totalizer Decoder Test (IEEE 754 FLOAT32 CDAB)
Location : C:\\laragon\\www\\Energy-Tracker\\tools\\mfo-discovery\\test_totalizer_decoder.py
Safety   : Offline math only. No Modbus, no database, no production changes.
"""

import argparse
import json
from pathlib import Path
import struct
import sys


def decode_float32_cdab(regs: list[int]) -> dict:
    if len(regs) != 4:
        raise ValueError("Harus tepat 4 raw register (40001..40004).")
    for r in regs:
        if not (0 <= r <= 65535):
            raise ValueError(f"Register di luar rentang 16-bit (0..65535): {r}")

    r0, r1, r2, r3 = regs
    packed = struct.pack(">HH", r3, r2)
    m3_low = struct.unpack(">f", packed)[0]
    combined_hex = f"0x{r3:04X}{r2:04X}"

    return {
        "raw_decimal": regs,
        "raw_hex": [f"0x{v:04X}" for v in regs],
        "high_group_raw": [r0, r1],
        "low_group_raw": [r2, r3],
        "combined_hex_cdab": combined_hex,
        "decoded_m3": m3_low,
        "decoded_liters": m3_low * 1000.0,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Offline MFO Totalizer Decoder Test (FLOAT32 CDAB)")
    parser.add_argument(
        "--regs",
        type=int,
        nargs=4,
        default=[0, 0, 58776, 16046],
        metavar=("R40001", "R40002", "R40003", "R40004"),
        help="4 raw register desimal (default: 0 0 58776 16046)",
    )
    parser.add_argument(
        "--lcd-m3",
        type=float,
        default=None,
        help="Angka pembanding LCD dalam m3 (opsional, mis. 0.3416)",
    )
    parser.add_argument(
        "--batch",
        type=str,
        default=None,
        help="Path file JSON berisi array sampel: [{timestamp, regs, lcd_m3}, ...]",
    )
    args = parser.parse_args()

    if args.batch:
        samples = json.loads(Path(args.batch).read_text(encoding="utf-8"))
        print("========================================================================================================")
        print(f"{'Timestamp':<20} | {'Raw Registers':<22} | {'Dec (m3)':<10} | {'Dec (L)':<10} | {'LCD (m3)':<9} | {'Diff (L)':<9} | {'Diff (%)'}")
        print("--------------------------------------------------------------------------------------------------------")
        for s in samples:
            ts = str(s.get("timestamp", "-"))
            regs = s["regs"]
            lcd = s.get("lcd_m3")
            res = decode_float32_cdab(regs)
            if lcd is not None and lcd > 0:
                diff_l = abs(res["decoded_liters"] - (lcd * 1000.0))
                diff_pct = (diff_l / (lcd * 1000.0)) * 100.0
                lcd_str, diff_l_str, diff_pct_str = f"{lcd:.4f}", f"{diff_l:.4f}", f"{diff_pct:.4f}%"
            else:
                lcd_str, diff_l_str, diff_pct_str = "-", "-", "-"
            print(
                f"{ts:<20} | {str(regs):<22} | {res['decoded_m3']:<10.6f} | {res['decoded_liters']:<10.4f} | "
                f"{lcd_str:<9} | {diff_l_str:<9} | {diff_pct_str}"
            )
        print("========================================================================================================")
        return 0

    res = decode_float32_cdab(args.regs)

    print("============================================================")
    print("MFO TOTALIZER DECODER TEST (OFFLINE — FLOAT32 CDAB)")
    print("============================================================")
    print(f"Raw Decimal       : {res['raw_decimal']}")
    print(f"Raw Hex           : {res['raw_hex']}")
    print(f"40001-40002 (High): {res['high_group_raw']}")
    print(f"40003-40004 (Low) : {res['low_group_raw']} -> Combined CDAB: {res['combined_hex_cdab']}")
    print(f"Decoded (m3)      : {res['decoded_m3']:.7f} m3")
    print(f"Decoded (Liter)   : {res['decoded_liters']:.4f} L")

    if args.lcd_m3 is not None:
        diff_m3 = abs(res["decoded_m3"] - args.lcd_m3)
        diff_l = diff_m3 * 1000.0
        print("------------------------------------------------------------")
        print(f"LCD Reference     : {args.lcd_m3:.4f} m3 ({args.lcd_m3 * 1000.0:.2f} L)")
        print(f"Selisih           : {diff_m3:.7f} m3 ({diff_l:.4f} L)")
    print("============================================================")
    return 0


if __name__ == "__main__":
    sys.exit(main())
