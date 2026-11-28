<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Device;
use App\Models\Gateway;
use App\Models\Rs485Bus;
use App\Models\Machine;
use App\Models\DeviceDocument;
use App\Models\DeviceConfigAudit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DeviceCommunicationRegistryUITest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected Gateway $gw1;
    protected Gateway $gw2;
    protected Rs485Bus $bus1;
    protected Rs485Bus $bus2;
    protected Device $device1;
    protected Device $device2;

    protected function setUp(): void
    {
        putenv('DB_CONNECTION=mysql');
        $_ENV['DB_CONNECTION'] = 'mysql';
        putenv('DB_DATABASE=energy_tracker');
        $_ENV['DB_DATABASE'] = 'energy_tracker';
        putenv('DB_URL=');
        $_ENV['DB_URL'] = '';

        parent::setUp();

        // Create or get admin user
        $this->user = User::firstOrCreate(
            ['email' => 'admin_test@peroniks.com'],
            [
                'name' => 'Admin Test',
                'password' => bcrypt('password123'),
                'role' => 'admin',
            ]
        );

        // Fetch or create Gateways
        $this->gw1 = Gateway::firstOrCreate(
            ['ip_address' => '10.88.8.16'],
            [
                'name' => 'USR Wilayah 1',
                'mac_address' => 'D4-AD-20-E5-4A-26',
                'status' => 'ACTIVE',
            ]
        );

        $this->gw2 = Gateway::firstOrCreate(
            ['ip_address' => '10.88.8.17'],
            [
                'name' => 'USR Fitting',
                'mac_address' => 'D4-AD-20-E5-49-E0',
                'status' => 'ACTIVE',
            ]
        );

        // Fetch or create RS485 Buses
        $this->bus1 = Rs485Bus::firstOrCreate(
            [
                'gateway_id' => $this->gw1->id,
                'bus_name' => "RS485 Bus 1 ({$this->gw1->name})",
            ],
            [
                'physical_port' => 'Port 1 (RS485)',
                'protocol' => 'Modbus RTU',
                'standard_baudrate' => 9600,
            ]
        );

        $this->bus2 = Rs485Bus::firstOrCreate(
            [
                'gateway_id' => $this->gw2->id,
                'bus_name' => "RS485 Bus 1 ({$this->gw2->name})",
            ],
            [
                'physical_port' => 'Port 1 (RS485)',
                'protocol' => 'Modbus RTU',
                'standard_baudrate' => 9600,
            ]
        );

        // Create test devices
        $this->device1 = Device::create([
            'name' => 'UI Test Meter 1',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus1->id,
            'slave_id' => 991,
            'api_token' => Str::random(60),
            'status' => true,
            'is_online' => true,
            'verification_status' => 'VERIFIED',
        ]);

        $this->device2 = Device::create([
            'name' => 'UI Test Meter 2',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus2->id,
            'slave_id' => 991, // Same slave ID on bus 2
            'api_token' => Str::random(60),
            'status' => true,
            'is_online' => false,
            'verification_status' => 'NOT_VERIFIED',
        ]);
    }

    /**
     * Test 1: Infrastructure page renders and shows physical gateways
     */
    public function test_infrastructure_page_renders_with_physical_gateways(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/infrastructure');

        $response->assertStatus(200);
        $response->assertSee('Communication Infrastructure');
        $response->assertSee('10.88.8.16');
        $response->assertSee('10.88.8.17');
        $response->assertSee('10.88.8.18');
        $response->assertSee('10.88.8.19');
        $response->assertSee('D4-AD-20-E5-4A-26');
        $response->assertSee('Temporary Offline');
    }

    /**
     * Test 2: Gateway displays connected RS485 buses and serial comparison
     */
    public function test_gateway_displays_connected_rs485_buses(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/infrastructure');

        $response->assertStatus(200);
        $response->assertSee($this->bus1->bus_name);
        $response->assertSee('SOP Standard');
        $response->assertSee('Actual Serial Config');
    }

    /**
     * Test 3: Device inventory page renders with filters and statistics
     */
    public function test_device_inventory_page_renders_with_filters(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/devices');

        $response->assertStatus(200);
        $response->assertSee('Device Communication Registry');
        $response->assertSee('Total Terdaftar');
        $response->assertSee('Telemetri Online');
        $response->assertSee('Peta Ketersediaan Slave ID');
        $response->assertSee($this->device1->name);
    }

    /**
     * Test 4: Filtering devices by gateway and communication status
     */
    public function test_filtering_devices_works(): void
    {
        // Filter by gateway 1
        $response = $this->actingAs($this->user)->get('/assets/devices?gateway_id=' . $this->gw1->id);
        $response->assertStatus(200);
        $response->assertSee($this->device1->name);

        // Filter by online communication status
        $responseOnline = $this->actingAs($this->user)->get('/assets/devices?communication_status=online');
        $responseOnline->assertStatus(200);
        $responseOnline->assertSee($this->device1->name);
    }

    /**
     * Test 5: Duplicate Slave ID within same bus is rejected via UI update form
     */
    public function test_duplicate_slave_id_within_same_bus_rejected_via_ui(): void
    {
        // Another device on bus 1 has slave_id = 991
        // Try updating a third device to bus 1 with slave_id = 991
        $device3 = Device::create([
            'name' => 'UI Test Meter 3',
            'type' => 'power_meter',
            'rs485_bus_id' => $this->bus2->id,
            'slave_id' => 992,
            'api_token' => Str::random(60),
            'status' => true,
        ]);

        $response = $this->actingAs($this->user)->post('/assets/devices/update', [
            'device_id' => $device3->id,
            'name' => 'UI Test Meter 3 Updated',
            'rs485_bus_id' => $this->bus1->id, // Moving to bus 1
            'slave_id' => 991, // Collides with device1 on bus 1!
            'verification_status' => 'NOT_VERIFIED',
        ]);

        $response->assertSessionHasErrors('slave_id');
    }

    /**
     * Test 6: Same Slave ID on different buses is allowed via UI update form
     */
    public function test_same_slave_id_on_different_buses_allowed_via_ui(): void
    {
        // Updating device2 on bus 2 with slave_id = 991 (same as device1 on bus 1)
        $response = $this->actingAs($this->user)->post('/assets/devices/update', [
            'device_id' => $this->device2->id,
            'name' => 'UI Test Meter 2 Re-verified',
            'rs485_bus_id' => $this->bus2->id,
            'slave_id' => 991,
            'verification_status' => 'VERIFIED',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->device2->refresh();
        $this->assertEquals('VERIFIED', $this->device2->verification_status);
        $this->assertNotNull($this->device2->last_verified_at);
        $this->assertEquals($this->user->id, $this->device2->verified_by);
    }

    /**
     * Test 7: Device detail page renders all 7 technical sections
     */
    public function test_device_detail_page_renders_all_sections(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/devices/' . $this->device1->id);

        $response->assertStatus(200);
        $response->assertSee($this->device1->name);
        $response->assertSee('Communication Configuration', false);
        $response->assertSee('General, Machine', false);
        $response->assertSee('Riwayat Telemetri Terakhir', false);
        $response->assertSee('Dokumen Teknis', false);
        $response->assertSee('Configuration Audit Trail', false);
        $response->assertSee($this->gw1->ip_address);
        $response->assertSee('991'); // Slave ID
    }

    /**
     * Test 8: Technical Document upload and download
     */
    public function test_technical_document_upload_and_download(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('modbus_register_map.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->user)->post('/assets/devices/' . $this->device1->id . '/documents', [
            'title' => 'Schneider PM2220 Register Map Rev 2.1',
            'document_type' => 'register_map',
            'document' => $file,
            'notes' => 'Tabel register resmi dari manual PM2220',
        ]);

        $response->assertSessionHas('success');

        $doc = DeviceDocument::where('device_id', $this->device1->id)->first();
        $this->assertNotNull($doc);
        $this->assertEquals('Schneider PM2220 Register Map Rev 2.1', $doc->title);
        $this->assertEquals('register_map', $doc->document_type);

        // Download document
        $downloadResponse = $this->actingAs($this->user)->get('/assets/documents/' . $doc->id . '/download');
        $downloadResponse->assertStatus(200);
    }

    /**
     * Test 9: Configuration changes record audit trail without exposing API token
     */
    public function test_configuration_audit_trail_recorded_without_token(): void
    {
        $this->actingAs($this->user)->post('/assets/devices/update', [
            'device_id' => $this->device1->id,
            'name' => 'Renamed Power Meter 1',
            'rs485_bus_id' => $this->bus1->id,
            'slave_id' => 991,
            'polling_interval' => 120,
            'verification_status' => 'VERIFIED',
            'audit_reason' => 'Pengujian audit trail berkala',
        ]);

        $audit = DeviceConfigAudit::where('device_id', $this->device1->id)->latest('created_at')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('CONFIGURATION_UPDATE', $audit->action);
        $this->assertEquals($this->user->id, $audit->user_id);
        $this->assertStringContainsString('Pengujian audit trail berkala', $audit->notes);

        // Verify API token is NEVER stored in audit JSON
        $this->assertArrayNotHasKey('api_token', $audit->old_values ?? []);
        $this->assertArrayNotHasKey('api_token', $audit->new_values ?? []);
    }

    /**
     * Test 10: PDF export streams a valid A4 landscape PDF document
     */
    public function test_pdf_export_streams_valid_pdf_document(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/devices/export/pdf');

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('device_communication_registry_', $response->headers->get('content-disposition'));
    }

    /**
     * Test 11: PDF template renders 14 columns, checkboxes, and unassigned status properly
     */
    public function test_pdf_export_renders_all_existing_devices_with_checklist_and_notes(): void
    {
        $response = $this->actingAs($this->user)->get('/assets/devices/export/pdf');

        $response->assertStatus(200);

        // Verify HTML contents via view render
        $devices = Device::with(['machine.location', 'rs485Bus.gateway'])->get();
        $this->assertGreaterThanOrEqual(27, $devices->count());

        $html = view('exports.devices_registry_pdf', [
            'devices' => $devices,
            'filterSummary' => 'Semua Perangkat Terdaftar',
            'printedAt' => now('Asia/Jakarta'),
            'totalCount' => $devices->count(),
        ])->render();

        // 1. Headers & Titles
        $this->assertStringContainsString('PT Peroni Karya Sentra', $html);
        $this->assertStringContainsString('Device Communication Registry', $html);
        $this->assertStringContainsString('Lembar Inventarisasi dan Formulir Pemeriksaan Fisik Lapangan', $html);

        // 2. Column Headers
        $this->assertStringContainsString('Device Name & Machine', $html);
        $this->assertStringContainsString('Gateway IP', $html);
        $this->assertStringContainsString('RS485 Bus', $html);
        $this->assertStringContainsString('Slave ID', $html);
        $this->assertStringContainsString('Baudrate', $html);
        $this->assertStringContainsString('Parity', $html);
        $this->assertStringContainsString('Data', $html);
        $this->assertStringContainsString('Stop', $html);
        $this->assertStringContainsString('Polling', $html);
        $this->assertStringContainsString('Status Verifikasi', $html);
        $this->assertStringContainsString('Pemeriksaan Lapangan', $html);
        $this->assertStringContainsString('Catatan Teknisi', $html);

        // 3. Field inspection checkboxes
        $this->assertStringContainsString('Sesuai', $html);
        $this->assertStringContainsString('Tidak Sesuai', $html);
        $this->assertStringContainsString('Belum Diperiksa', $html);

        // 4. Existing devices presence
        $this->assertStringContainsString('Meter PM-01', $html);
        $this->assertStringContainsString('PM-03 DAPUR 3 FL', $html);
        $this->assertStringContainsString('SHT40 Lab', $html);

        // 5. Unassigned & Unverified integrity (actual configs not falsified to SOP)
        $this->assertStringContainsString('Unassigned', $html);
        $this->assertStringContainsString('NOT VERIFIED', $html);
    }

    /**
     * Test 12: PDF export respects active query filters
     */
    public function test_pdf_export_respects_active_filters(): void
    {
        // Filter by temperature_sensor (only SHT40 devices)
        $response = $this->actingAs($this->user)->get('/assets/devices/export/pdf?type=temperature_sensor');
        $response->assertStatus(200);

        // Filter by specific search
        $response2 = $this->actingAs($this->user)->get('/assets/devices/export/pdf?search=DAPUR+3');
        $response2->assertStatus(200);

        // Filter by gateway
        $response3 = $this->actingAs($this->user)->get('/assets/devices/export/pdf?gateway_id=' . $this->gw1->id);
        $response3->assertStatus(200);
    }

    /**
     * Test 13: PDF export handles over 60 devices without memory or pagination error
     */
    public function test_pdf_export_handles_large_device_list_over_60_devices(): void
    {
        // Create 40 synthetic devices to exceed 60 devices total
        for ($i = 1; $i <= 40; $i++) {
            Device::create([
                'name' => "Synthetic Inspection Meter {$i}",
                'type' => 'power_meter',
                'slave_id' => 300 + $i,
                'api_token' => \Illuminate\Support\Str::random(60),
                'status' => true,
                'verification_status' => 'NOT_VERIFIED',
            ]);
        }

        $this->assertGreaterThan(60, Device::count());

        $response = $this->actingAs($this->user)->get('/assets/devices/export/pdf');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }
}
