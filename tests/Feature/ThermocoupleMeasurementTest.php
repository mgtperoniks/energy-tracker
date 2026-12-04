<?php

namespace Tests\Feature;

use App\Models\ThermocoupleMeasurement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ThermocoupleMeasurementTest extends TestCase
{
    use DatabaseTransactions;

    private const TOKEN = 'test-thermocouple-token-123';

    private int $baselineCount = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baselineCount = ThermocoupleMeasurement::count();
        config(['services.thermocouple.api_token' => self::TOKEN]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'measurement_number' => 79,
            'temperature_raw'    => 1719,
            'gun_number'         => 1,
            'measured_at'        => '2026-12-02T15:41:29',
        ], $overrides);
    }

    private function postReading(array $payload, ?string $token = self::TOKEN)
    {
        $headers = $token !== null ? ['X-Device-Token' => $token] : [];
        return $this->postJson('/api/thermocouple/readings', $payload, $headers);
    }

    // ---------------- API ----------------

    public function test_valid_measurement_is_saved(): void
    {
        $this->postReading($this->payload())
            ->assertStatus(201)
            ->assertJson(['status' => 'success', 'measured_at' => '2026-12-02 15:41:29']);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 1);
        $this->assertDatabaseHas('thermocouple_measurements', [
            'measurement_number' => 79,
            'temperature_raw'    => 1719,
            'gun_number'         => 1,
        ]);
    }

    public function test_utc_timestamp_is_converted_to_app_timezone(): void
    {
        $this->postReading($this->payload(['measured_at' => '2026-12-02T08:41:29Z']))
            ->assertStatus(201)
            ->assertJson(['measured_at' => '2026-12-02 15:41:29']);
    }

    public function test_exact_resend_is_ignored(): void
    {
        $this->postReading($this->payload())->assertStatus(201);
        $this->postReading($this->payload())
            ->assertStatus(200)
            ->assertJson(['status' => 'duplicate_ignored']);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 1);
    }

    public function test_resend_with_slightly_different_timestamp_is_ignored(): void
    {
        $this->postReading($this->payload())->assertStatus(201);
        $this->postReading($this->payload(['measured_at' => '2026-12-02T15:41:34']))
            ->assertStatus(200)
            ->assertJson(['status' => 'duplicate_ignored']);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 1);
    }

    public function test_same_number_after_rollover_days_later_is_saved(): void
    {
        $this->postReading($this->payload())->assertStatus(201);
        $this->postReading($this->payload(['measured_at' => '2026-12-07T09:00:00']))->assertStatus(201);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 2);
    }

    public function test_next_measurement_is_saved(): void
    {
        $this->postReading($this->payload())->assertStatus(201);
        $this->postReading($this->payload([
            'measurement_number' => 80,
            'temperature_raw'    => 1736,
            'measured_at'        => '2026-12-02T15:43:01',
        ]))->assertStatus(201);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 2);
    }

    public function test_out_of_range_temperatures_are_rejected(): void
    {
        foreach ([36, 37, 57, 1499, 1801, 9999] as $temp) {
            $this->postReading($this->payload(['temperature_raw' => $temp]))
                ->assertStatus(422)
                ->assertJson(['status' => 'validation_error'])
                ->assertJsonValidationErrors(['temperature_raw']);
        }

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount);
    }

    public function test_valid_measurement_without_gun_number_is_saved(): void
    {
        $base = $this->payload();
        unset($base['gun_number']);

        $this->postReading($base)->assertStatus(201);
        $this->postReading($this->payload(['measurement_number' => 80, 'gun_number' => null, 'measured_at' => '2026-12-02T15:42:00']))->assertStatus(201);
        $this->postReading($this->payload(['measurement_number' => 81, 'gun_number' => 0, 'measured_at' => '2026-12-02T15:43:00']))->assertStatus(201);
        $this->postReading($this->payload(['measurement_number' => 82, 'gun_number' => 9999, 'measured_at' => '2026-12-02T15:44:00']))->assertStatus(201);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount + 4);
        $this->assertDatabaseHas('thermocouple_measurements', [
            'measurement_number' => 79,
            'temperature_raw'    => 1719,
            'gun_number'         => null,
        ]);
    }

    public function test_invalid_fields_are_rejected(): void
    {
        $this->postReading($this->payload(['measurement_number' => 0]))->assertStatus(422);
        $this->postReading($this->payload(['measurement_number' => 256]))->assertStatus(422);
        $this->postReading($this->payload(['gun_number' => -1]))->assertStatus(422);
        $this->postReading($this->payload(['gun_number' => 'invalid']))->assertStatus(422);
        $this->postReading($this->payload(['measured_at' => 'not-a-date']))->assertStatus(422);
        $this->postReading([])->assertStatus(422);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount);
    }

    public function test_missing_or_wrong_token_is_rejected(): void
    {
        $this->postReading($this->payload(), null)->assertStatus(401);
        $this->postReading($this->payload(), 'wrong-token')->assertStatus(401);

        $this->assertDatabaseCount('thermocouple_measurements', $this->baselineCount);
    }

    public function test_power_meter_device_token_is_not_accepted(): void
    {
        // Thermocouple ingestion uses its own token, not a power meter device token.
        $this->postReading($this->payload(), 'some-power-meter-api-token')->assertStatus(401);
    }

    public function test_unconfigured_token_returns_503(): void
    {
        config(['services.thermocouple.api_token' => null]);
        $this->postReading($this->payload())->assertStatus(503);
    }

    // ---------------- Report ----------------

    private function seedMeasurements(): void
    {
        ThermocoupleMeasurement::create(['measurement_number' => 71, 'temperature_raw' => 1715, 'gun_number' => 1,    'measured_at' => '2026-12-01 14:36:00']);
        ThermocoupleMeasurement::create(['measurement_number' => 72, 'temperature_raw' => 1727, 'gun_number' => null, 'measured_at' => '2026-12-02 14:37:05']);
        ThermocoupleMeasurement::create(['measurement_number' => 5,  'temperature_raw' => 1650, 'gun_number' => 2,    'measured_at' => '2026-12-02 15:10:00']);
        ThermocoupleMeasurement::create(['measurement_number' => 73, 'temperature_raw' => 1736, 'gun_number' => 1,    'measured_at' => '2026-11-01 10:00:00']);
    }

    public function test_report_requires_authentication(): void
    {
        $this->get('/analytics/thermocouple')->assertRedirect('/login');
    }

    public function test_report_shows_empty_state_without_data(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple?start_date=2025-01-01&end_date=2025-01-02')
            ->assertOk()
            ->assertSee('Thermocouple Measurement Report')
            ->assertSee('Belum ada data pengukuran thermocouple pada rentang tanggal ini.');
    }

    public function test_report_lists_measurements_and_chart_without_requiring_gun(): void
    {
        $this->seedMeasurements();

        $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple?start_date=2026-12-01&end_date=2026-12-02')
            ->assertOk()
            ->assertSee('1715')
            ->assertSee('1727')
            ->assertSee('1650')
            ->assertDontSee('1736')
            ->assertSee('Gun #1')
            ->assertSee('thermocoupleChart');
    }

    public function test_report_rejects_invalid_range(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple?start_date=2026-12-05&end_date=2026-12-01')
            ->assertOk()
            ->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.');

        $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple?start_date=2026-01-01&end_date=2026-12-01')
            ->assertOk()
            ->assertSee('Maksimal rentang laporan adalah 45 hari.');
    }

    public function test_excel_export_downloads(): void
    {
        $this->seedMeasurements();

        $response = $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple/export?start_date=2026-12-01&end_date=2026-12-02');

        $response->assertOk();
        $this->assertStringContainsString('thermocouple_measurement_report_', $response->headers->get('content-disposition'));
    }

    public function test_pdf_export_streams(): void
    {
        $this->seedMeasurements();

        $response = $this->actingAs(User::factory()->create())
            ->get('/analytics/thermocouple/pdf?start_date=2026-12-01&end_date=2026-12-02');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
