<?php

namespace Tests\Unit;

use App\Services\FlowmeterTotalizerDecoder;
use PHPUnit\Framework\TestCase;

class FlowmeterTotalizerDecoderTest extends TestCase
{
    private FlowmeterTotalizerDecoder $decoder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->decoder = new FlowmeterTotalizerDecoder();
    }

    public function test_decodes_actual_sample(): void
    {
        $raw = [0, 0, 58776, 16046];
        $res = $this->decoder->decode($raw);

        $this->assertTrue($res['valid']);
        $this->assertNull($res['error']);
        $this->assertEqualsWithDelta(0.3415954, $res['m3'], 0.000001);
        $this->assertEqualsWithDelta(341.5954, $res['liters'], 0.001);
        $this->assertSame([0, 0, 58776, 16046], $raw);
    }

    public function test_decodes_zero_registers(): void
    {
        $res = $this->decoder->decode([0, 0, 0, 0]);

        $this->assertTrue($res['valid']);
        $this->assertSame(0.0, $res['m3']);
        $this->assertSame(0.0, $res['liters']);
    }

    public function test_rejects_incomplete_or_null_registers(): void
    {
        foreach ([null, [], [0, 0, 58776], [0, 0, 58776, 16046, 1]] as $input) {
            $res = $this->decoder->decode($input);
            $this->assertFalse($res['valid']);
            $this->assertNull($res['m3']);
            $this->assertNull($res['liters']);
            $this->assertNotNull($res['error']);
        }
    }

    public function test_rejects_out_of_range_or_non_int_registers(): void
    {
        foreach ([[-1, 0, 0, 0], [0, 0, 65536, 0], [0, 0, '58776', 16046]] as $input) {
            $res = $this->decoder->decode($input);
            $this->assertFalse($res['valid']);
            $this->assertNull($res['m3']);
            $this->assertNull($res['liters']);
        }
    }

    public function test_rejects_nan_inf_and_negative_decoded_values(): void
    {
        // NaN: 0x7FC00000 -> r3=0x7FC0, r2=0x0000
        $this->assertFalse($this->decoder->decode([0, 0, 0, 0x7FC0])['valid']);
        // +Inf: 0x7F800000 -> r3=0x7F80, r2=0x0000
        $this->assertFalse($this->decoder->decode([0, 0, 0, 0x7F80])['valid']);
        // -1.0: 0xBF800000 -> r3=0xBF80, r2=0x0000
        $this->assertFalse($this->decoder->decode([0, 0, 0, 0xBF80])['valid']);
    }

    public function test_decodes_multiple_valid_float32_values_and_preserves_immutability(): void
    {
        $cases = [
            ['regs' => [0, 0, 0x0000, 0x3FC0], 'expected_m3' => 1.5],
            ['regs' => [0, 0, 0x851F, 0x4145], 'expected_m3' => 12.345],
            ['regs' => [0, 0, 0xFA00, 0x42C7], 'expected_m3' => 99.98828],
        ];

        foreach ($cases as $case) {
            $raw = $case['regs'];
            $snapshot = $raw;
            $res = $this->decoder->decode($raw);

            $this->assertTrue($res['valid']);
            $this->assertEqualsWithDelta($case['expected_m3'], $res['m3'], 0.001);
            $this->assertSame($res['m3'] * 1000.0, $res['liters']);
            $this->assertSame($snapshot, $raw);
        }
    }
}
