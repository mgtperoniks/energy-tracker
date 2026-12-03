<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ThermocoupleMeasurement;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Ingestion endpoint for the thermocouple poller.
 *
 * POST /api/thermocouple/readings
 * Header: X-Device-Token: <THERMOCOUPLE_API_TOKEN>
 *
 * Responses:
 *   201 {"status":"success"}
 *   200 {"status":"duplicate_ignored"}
 *   401 {"status":"error"}             (missing / invalid token)
 *   422 {"status":"validation_error"}
 *   503 {"status":"error"}             (token not configured on server)
 */
class ThermocoupleReadingController extends Controller
{
    public function store(Request $request)
    {
        // --- 1. Authentication (same header as the power meter poller) ---
        $expected = (string) config('services.thermocouple.api_token', '');
        if ($expected === '') {
            Log::warning('Thermocouple ingestion rejected: THERMOCOUPLE_API_TOKEN not configured');
            return response()->json([
                'status'  => 'error',
                'message' => 'Thermocouple ingestion is not configured on the server.',
            ], 503);
        }

        $token = (string) $request->header('X-Device-Token', '');
        if ($token === '' || !hash_equals($expected, $token)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Missing or invalid X-Device-Token header.',
            ], 401);
        }

        // --- 2. Normalize optional gun_number & validate ---
        $input = $request->all();
        if (array_key_exists('gun_number', $input)) {
            $rawGun = $input['gun_number'];
            if ($rawGun === '' || $rawGun === null || $rawGun === 0 || $rawGun === '0' || $rawGun === 9999 || $rawGun === '9999') {
                $input['gun_number'] = null;
            }
        }

        $validator = Validator::make($input, [
            'measurement_number' => 'required|integer|between:' . ThermocoupleMeasurement::NUMBER_MIN . ',' . ThermocoupleMeasurement::NUMBER_MAX,
            'temperature_raw'    => 'required|integer|between:' . ThermocoupleMeasurement::TEMP_MIN . ',' . ThermocoupleMeasurement::TEMP_MAX,
            'gun_number'         => 'nullable|integer|between:1,9998',
            'measured_at'        => 'required|date',
        ]);

        if ($validator->fails()) {
            Log::notice('Thermocouple ingestion validation failed', [
                'errors'  => $validator->errors()->toArray(),
                'payload' => $request->only(['measurement_number', 'temperature_raw', 'gun_number', 'measured_at']),
            ]);
            return response()->json([
                'status'  => 'validation_error',
                'message' => 'Payload rejected.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $tz   = config('app.timezone', 'Asia/Jakarta');

        // Timestamps with an explicit offset (e.g. +00:00 / Z) are honoured;
        // naive timestamps are interpreted as app timezone (WIB).
        $measuredAt = Carbon::parse($data['measured_at'], $tz)->setTimezone($tz)->floorSecond();

        $number = (int) $data['measurement_number'];
        $temp   = (int) $data['temperature_raw'];
        $gun    = isset($data['gun_number']) ? (int) $data['gun_number'] : null;

        // --- 3. Dedup + insert ---
        try {
            $result = DB::transaction(function () use ($number, $temp, $gun, $measuredAt) {
                $window = ThermocoupleMeasurement::DEDUP_WINDOW_HOURS;

                $duplicate = ThermocoupleMeasurement::where('measurement_number', $number)
                    ->where('temperature_raw', $temp)
                    ->whereBetween('measured_at', [
                        $measuredAt->copy()->subHours($window),
                        $measuredAt->copy()->addHours($window),
                    ])
                    ->lockForUpdate()
                    ->first();

                if ($duplicate) {
                    return ['duplicate' => true, 'id' => $duplicate->id];
                }

                $row = ThermocoupleMeasurement::create([
                    'measurement_number' => $number,
                    'temperature_raw'    => $temp,
                    'gun_number'         => $gun,
                    'measured_at'        => $measuredAt,
                ]);

                return ['duplicate' => false, 'id' => $row->id];
            });
        } catch (QueryException $e) {
            // Exact replay raced past the check and hit the composite unique index.
            if (str_contains(strtolower($e->getMessage()), 'unique') || ($e->errorInfo[1] ?? null) == 1062) {
                return response()->json(['status' => 'duplicate_ignored'], 200);
            }
            Log::error('Thermocouple ingestion DB error', ['error' => $e->getMessage()]);
            return response()->json(['status' => 'error', 'message' => 'Database error.'], 500);
        }

        if ($result['duplicate']) {
            Log::info('Thermocouple measurement duplicate ignored', ['id' => $result['id'], 'number' => $number]);
            return response()->json([
                'status' => 'duplicate_ignored',
                'id'     => $result['id'],
            ], 200);
        }

        Log::info('Thermocouple measurement saved', [
            'id' => $result['id'], 'number' => $number, 'temp' => $temp, 'gun' => $gun,
        ]);

        return response()->json([
            'status'      => 'success',
            'id'          => $result['id'],
            'measured_at' => $measuredAt->toDateTimeString(),
        ], 201);
    }
}
