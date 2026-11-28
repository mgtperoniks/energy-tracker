<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Device;
use App\Models\Gateway;
use App\Models\Rs485Bus;
use App\Models\Machine;
use App\Models\Location;
use App\Models\PowerReadingRaw;
use App\Models\EnvironmentalReading;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Rules\UniqueSlaveIdInBus;
use Illuminate\Support\Facades\Validator;

class DeviceCommunicationRegistryFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected Gateway $gateway1;
    protected Gateway $gateway2;
    protected Rs485Bus $bus1;
    protected Rs485Bus $bus2;
    protected Device $deviceA;
    protected Device $deviceB;

    protected function setUp(): void
    {
        putenv('DB_CONNECTION=mysql');
        $_ENV['DB_CONNECTION'] = 'mysql';
        putenv('DB_DATABASE=energy_tracker');
        $_ENV['DB_DATABASE'] = 'energy_tracker';
        putenv('DB_URL=');
        $_ENV['DB_URL'] = '';

        parent::setUp();

        // 1. Setup Gateways with unique IP for test
        $suffix = rand(100, 999);
        $this->gateway1 = Gateway::create([
            'name' => 'USR-TCP232-01-Test',
            'manufacturer' => 'USR IOT',
            'model' => 'USR-TCP232-304',
            'ip_address' => '10.88.99.' . $suffix,
            'tcp_port' => 502,
            'connection_mode' => 'modbus_tcp',
            'status' => 'ACTIVE',
            'location' => 'Main Plant Area 1',
        ]);

        $this->gateway2 = Gateway::create([
            'name' => 'USR-TCP232-02-Test',
            'manufacturer' => 'USR IOT',
            'model' => 'USR-TCP232-304',
            'ip_address' => '10.88.99.' . ($suffix + 1),
            'tcp_port' => 502,
            'connection_mode' => 'modbus_tcp',
            'status' => 'ACTIVE',
            'location' => 'Main Plant Area 2',
        ]);

        // 2. Setup RS485 Buses
        $this->bus1 = Rs485Bus::create([
            'gateway_id' => $this->gateway1->id,
            'bus_name' => 'Bus-Test-P1',
            'physical_port' => 'Port 1',
            'protocol' => 'Modbus RTU',
            'baudrate' => null, // UNKNOWN / NOT VERIFIED
            'parity' => 'UNKNOWN',
            'verification_status' => 'NOT_VERIFIED',
        ]);

        $this->bus2 = Rs485Bus::create([
            'gateway_id' => $this->gateway2->id,
            'bus_name' => 'Bus-Test-P2',
            'physical_port' => 'Port 1',
            'protocol' => 'Modbus RTU',
            'baudrate' => null, // UNKNOWN / NOT VERIFIED
            'parity' => 'UNKNOWN',
            'verification_status' => 'NOT_VERIFIED',
        ]);

        // 3. Setup Devices with IDENTICAL slave_id (990) on DIFFERENT buses
        $testSlaveId = 990;
        $this->deviceA = Device::create([
            'name' => 'Power Meter 1 (Bus 1)',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus1->id,
            'slave_id' => $testSlaveId,
            'api_token' => Str::random(60),
            'communication_type' => 'RS485',
            'status' => true,
            'is_online' => false,
        ]);

        $this->deviceB = Device::create([
            'name' => 'Power Meter 2 (Bus 2)',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus2->id,
            'slave_id' => $testSlaveId, // Same Slave ID as Device A!
            'api_token' => Str::random(60),
            'communication_type' => 'RS485',
            'status' => true,
            'is_online' => false,
        ]);
    }

    /**
     * Test 1: Telemetry with Device A's token routes exclusively to Device A
     */
    public function test_telemetry_with_token_a_routes_only_to_device_a(): void
    {
        $payload = [
            'slave_id'          => $this->deviceA->slave_id,
            'meter_boot_id'     => 'PM1-A',
            'kwh_total'         => 1234.5,
            'power_kw'          => 50.2,
            'voltage'           => 380.0,
            'current'           => 76.3,
            'power_factor'      => 0.98,
            'telemetry_quality' => 'GOOD',
            'is_offline'        => false,
            'recorded_at'       => now()->toDateTimeString(),
        ];

        $response = $this->postJson('/api/readings', $payload, [
            'X-Device-Token' => $this->deviceA->api_token,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        // Data must exist for Device A
        $this->assertDatabaseHas('power_readings_raw', [
            'device_id' => $this->deviceA->id,
            'meter_boot_id' => 'PM1-A',
            'kwh_total' => 1234.5,
        ]);

        // Data must NOT exist for Device B
        $this->assertDatabaseMissing('power_readings_raw', [
            'device_id' => $this->deviceB->id,
        ]);
    }

    /**
     * Test 2: Telemetry with Device B's token routes exclusively to Device B
     */
    public function test_telemetry_with_token_b_routes_only_to_device_b(): void
    {
        $payload = [
            'slave_id'          => $this->deviceB->slave_id,
            'meter_boot_id'     => 'PM1-B',
            'kwh_total'         => 8888.8,
            'power_kw'          => 12.4,
            'voltage'           => 382.0,
            'current'           => 18.9,
            'power_factor'      => 0.95,
            'telemetry_quality' => 'GOOD',
            'is_offline'        => false,
            'recorded_at'       => now()->toDateTimeString(),
        ];

        $response = $this->postJson('/api/readings', $payload, [
            'X-Device-Token' => $this->deviceB->api_token,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        // Data must exist for Device B
        $this->assertDatabaseHas('power_readings_raw', [
            'device_id' => $this->deviceB->id,
            'meter_boot_id' => 'PM1-B',
            'kwh_total' => 8888.8,
        ]);

        // Data must NOT exist for Device A
        $this->assertDatabaseMissing('power_readings_raw', [
            'device_id' => $this->deviceA->id,
            'meter_boot_id' => 'PM1-B',
        ]);
    }

    /**
     * Test 3: Multiple devices can legally share the same Slave ID across different buses
     */
    public function test_identical_slave_ids_allowed_on_different_buses(): void
    {
        $this->assertEquals($this->deviceA->slave_id, $this->deviceB->slave_id);
        $this->assertNotEquals($this->deviceA->rs485_bus_id, $this->deviceB->rs485_bus_id);

        $validator = Validator::make(
            ['slave_id' => $this->deviceB->slave_id],
            ['slave_id' => [new UniqueSlaveIdInBus($this->bus2->id, $this->deviceB->id)]]
        );

        $this->assertTrue($validator->passes());
    }

    /**
     * Test 4: Duplicate Slave ID within the SAME bus is rejected
     */
    public function test_duplicate_slave_id_within_same_bus_is_rejected(): void
    {
        // Try to validate a new device on bus 1 with the same slave_id
        $validator = Validator::make(
            ['slave_id' => $this->deviceA->slave_id],
            ['slave_id' => [new UniqueSlaveIdInBus($this->bus1->id)]]
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('sudah terdaftar pada RS485 Bus yang sama', $validator->errors()->first('slave_id'));

        // Also test database-level unique constraint
        $this->expectException(\Illuminate\Database\QueryException::class);
        Device::create([
            'name' => 'Conflicting Device on Bus 1',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus1->id,
            'slave_id' => $this->deviceA->slave_id, // Same as Device A on Bus 1!
            'api_token' => Str::random(60),
            'communication_type' => 'RS485',
            'status' => true,
        ]);
    }

    /**
     * Test 5: Legacy devices with NULL rs485_bus_id can coexist and function normally
     */
    public function test_legacy_devices_with_null_bus_id_coexist_normally(): void
    {
        $legacySlaveId = 985;

        // Legacy Device 1 (bus = null)
        $legacy1 = Device::create([
            'name' => 'Legacy Meter 1',
            'type' => 'power_meter',
            'rs485_bus_id' => null,
            'slave_id' => $legacySlaveId,
            'api_token' => Str::random(60),
            'communication_type' => 'RS485',
            'status' => true,
        ]);

        // Legacy Device 2 (bus = null, same slave_id) - allowed because NULL != NULL in unique index
        $legacy2 = Device::create([
            'name' => 'Legacy Meter 2',
            'type' => 'power_meter',
            'rs485_bus_id' => null,
            'slave_id' => $legacySlaveId,
            'api_token' => Str::random(60),
            'communication_type' => 'RS485',
            'status' => true,
        ]);

        $this->assertNotNull($legacy1->id);
        $this->assertNotNull($legacy2->id);

        // Validation rule does not block unassigned devices
        $validator = Validator::make(
            ['slave_id' => $legacySlaveId],
            ['slave_id' => [new UniqueSlaveIdInBus(null)]]
        );
        $this->assertTrue($validator->passes());

        // Ingestion for legacy device works seamlessly
        $response = $this->postJson('/api/readings', [
            'slave_id' => $legacySlaveId,
            'kwh_total' => 500.0,
            'recorded_at' => now()->toDateTimeString(),
        ], ['X-Device-Token' => $legacy1->api_token]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('power_readings_raw', [
            'device_id' => $legacy1->id,
            'kwh_total' => 500.0,
        ]);
    }

    /**
     * Test 6: SHT40 devices (temperature_sensor) are rejected by power readings endpoint
     */
    public function test_sht40_device_is_rejected_by_power_readings_endpoint(): void
    {
        $sht40 = Device::create([
            'name' => 'SHT40 Lab Sensor',
            'type' => 'temperature_sensor',
            'rs485_bus_id' => $this->bus2->id,
            'slave_id' => 53,
            'api_token' => Str::random(60),
            'communication_type' => 'TCP',
            'status' => true,
        ]);

        $response = $this->postJson('/api/readings', [
            'slave_id' => 53,
            'kwh_total' => 10.0,
        ], ['X-Device-Token' => $sht40->api_token]);

        $response->assertStatus(403);
        $response->assertJson(['status' => 'error', 'message' => 'Device type mismatch for power readings.']);

        // Environmental direct telemetry table remains independent
        EnvironmentalReading::create([
            'device_id' => $sht40->id,
            'temperature' => 28.5,
            'humidity' => 65.2,
            'recorded_at' => now(),
        ]);

        $this->assertDatabaseHas('environmental_readings', [
            'device_id' => $sht40->id,
            'temperature' => 28.5,
            'humidity' => 65.2,
        ]);
    }

    /**
     * Test 7: Verify Model Relationships (Gateway <-> Bus <-> Device)
     */
    public function test_model_relationships(): void
    {
        // Gateway -> Buses
        $this->assertCount(1, $this->gateway1->rs485Buses);
        $this->assertEquals($this->bus1->id, $this->gateway1->rs485Buses->first()->id);

        // Gateway -> Devices (via hasManyThrough)
        $this->assertCount(1, $this->gateway1->devices);
        $this->assertEquals($this->deviceA->id, $this->gateway1->devices->first()->id);

        // Bus -> Gateway
        $this->assertEquals($this->gateway1->id, $this->bus1->gateway->id);

        // Bus -> Devices
        $this->assertCount(1, $this->bus1->devices);
        $this->assertEquals($this->deviceA->id, $this->bus1->devices->first()->id);

        // Device -> Bus
        $this->assertEquals($this->bus1->id, $this->deviceA->rs485Bus->id);

        // Device -> Gateway (via hasOneThrough)
        $this->assertEquals($this->gateway1->id, $this->deviceA->gateway->id);
    }
}
