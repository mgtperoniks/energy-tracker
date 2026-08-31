<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Device;
use App\Models\PowerReadingRaw;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class PollerStandardizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        putenv('DB_CONNECTION=mysql');
        $_ENV['DB_CONNECTION'] = 'mysql';
        putenv('DB_DATABASE=energy_tracker');
        $_ENV['DB_DATABASE'] = 'energy_tracker';
        putenv('DB_URL=');
        $_ENV['DB_URL'] = '';

        parent::setUp();
    }

    public function test_ingest_telemetry_with_historical_timestamp(): void
    {
        $device = Device::firstOrCreate(
            ['slave_id' => 999, 'type' => 'power_meter'],
            [
                'name' => 'Test Standardized Meter',
                'api_token' => \Illuminate\Support\Str::random(60),
                'communication_type' => 'RS485',
                'status' => true,
                'is_online' => true,
                'last_seen_at' => now()->subHour(),
                'last_kwh_total' => 1000.0,
            ]
        );

        $historicalTime = '2026-08-30 10:00:00';
        $payload = [
            'slave_id'          => 999,
            'meter_boot_id'     => 'PM-TEST',
            'kwh_total'         => 1050.5,
            'power_kw'          => 25.5,
            'voltage'           => 380.0,
            'current'           => 38.5,
            'power_factor'      => 0.95,
            'telemetry_quality' => 'GOOD',
            'is_offline'        => false,
            'poll_duration_sec' => 1.5,
            'recorded_at'       => $historicalTime,
        ];

        $response = $this->postJson('/api/readings', $payload, ['X-Device-Token' => $device->api_token]);
        $response->assertStatus(200);

        // Verify power_readings_raw has the historical recorded_at
        $this->assertDatabaseHas('power_readings_raw', [
            'device_id'   => $device->id,
            'recorded_at' => $historicalTime,
            'kwh_total'   => 1050.5,
        ]);
    }

    public function test_device_live_status_not_overwritten_by_older_historical_replay(): void
    {
        $device = Device::firstOrCreate(
            ['slave_id' => 998, 'type' => 'power_meter'],
            [
                'name' => 'Test Replay Safety Meter',
                'api_token' => \Illuminate\Support\Str::random(60),
                'communication_type' => 'RS485',
                'status' => true,
                'is_online' => true,
                'last_seen_at' => now(),
                'last_kwh_total' => 5000.0,
            ]
        );

        $olderTime = '2026-08-25 08:00:00';
        $payload = [
            'slave_id'          => 998,
            'meter_boot_id'     => 'PM-TEST-REPLAY',
            'kwh_total'         => 4500.0,
            'power_kw'          => null,
            'voltage'           => null,
            'current'           => null,
            'power_factor'      => null,
            'telemetry_quality' => 'OFFLINE',
            'is_offline'        => true,
            'poll_duration_sec' => 30.0,
            'recorded_at'       => $olderTime,
        ];

        $response = $this->postJson('/api/readings', $payload, ['X-Device-Token' => $device->api_token]);
        $response->assertStatus(200);

        // Device must STILL be online with fresh last_seen_at (not reverted to 2026-08-25)
        $device->refresh();
        $this->assertTrue((bool)$device->is_online);
        $this->assertEquals(5000.0, (float)$device->last_kwh_total);
    }
}
