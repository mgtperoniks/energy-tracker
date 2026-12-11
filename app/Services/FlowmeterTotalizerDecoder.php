<?php

namespace App\Services;

/**
 * Isolated MFO Flowmeter Totalizer Decoder (Development).
 *
 * Decodes registers 40003-40004 (indices 2 and 3) as IEEE 754 FLOAT32
 * in word-swapped CDAB order (index 3 = high word, index 2 = low word).
 * Unit: m3 (liters = m3 * 1000).
 *
 * Scope Limitation: Only registers 40003-40004 (indices 2-3) are decoded.
 * Registers 40001-40002 (indices 0-1, high group >= 100) are NOT decoded
 * because their combined encoding/scaling has not been verified yet.
 *
 * Raw registers are never mutated.
 */
class FlowmeterTotalizerDecoder
{
    /**
     * @param  array<int, mixed>|null  $rawRegisters
     * @return array{valid: bool, m3: float|null, liters: float|null, error: string|null}
     */
    public function decode(?array $rawRegisters): array
    {
        if (!is_array($rawRegisters) || count($rawRegisters) !== 4) {
            return $this->invalid('Raw registers harus berisi tepat 4 elemen.');
        }

        $values = array_values($rawRegisters);
        foreach ($values as $idx => $val) {
            if (!is_int($val) || $val < 0 || $val > 65535) {
                return $this->invalid("Register index {$idx} harus integer uint16 (0..65535).");
            }
        }

        $r2 = $values[2];
        $r3 = $values[3];

        // Word-swapped CDAB: r3 is high 16-bit word, r2 is low 16-bit word
        $binary = pack('nn', $r3, $r2);
        $unpacked = unpack('Gval', $binary);
        $m3 = isset($unpacked['val']) ? (float) $unpacked['val'] : NAN;

        if (!is_finite($m3) || $m3 < 0.0) {
            return $this->invalid('Hasil decoding FLOAT32 tidak valid (NaN/Inf/negatif).');
        }

        return [
            'valid'  => true,
            'm3'     => $m3,
            'liters' => $m3 * 1000.0,
            'error'  => null,
        ];
    }

    /**
     * @return array{valid: bool, m3: float|null, liters: float|null, error: string|null}
     */
    private function invalid(string $message): array
    {
        return [
            'valid'  => false,
            'm3'     => null,
            'liters' => null,
            'error'  => $message,
        ];
    }
}
