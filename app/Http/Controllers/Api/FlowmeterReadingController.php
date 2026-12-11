<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FlowmeterReading;
use App\Services\FlowmeterTotalizerDecoder;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Ingestion endpoint for the MFO Flowmeter poller (Phase 1 — raw storage).
 *
 * POST /api/flowmeter/readings
 * Header: X-Device-Token: <FLOWMETER_API_TOKEN>
 */
class FlowmeterReadingController extends Controller
{
    public const DECODER_VERSION = 'MFO-F32-CDAB-v1';

    public function store(Request $request, FlowmeterTotalizerDecoder $decoder)
    {
        $expected = (string) config('services.flowmeter.api_token', '');
        if ($expected === '') {
            Log::warning('Flowmeter ingestion rejected: FLOWMETER_API_TOKEN not configured');
            return response()->json([
                'status'  => 'error',
                'message' => 'Flowmeter ingestion is not configured on the server.',
            ], 503);
        }

        $token = (string) $request->header('X-Device-Token', '');
        if ($token === '' || !hash_equals($expected, $token)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Missing or invalid X-Device-Token header.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'recorded_at'               => 'required|date',
            'communication_status'      => 'required|string|in:OK,TIMEOUT,MODBUS_ERROR,CONNECTION_FAILED',
            'raw_registers_totalizer'   => 'nullable|array|size:4',
            'raw_registers_totalizer.*' => 'integer|between:0,65535',
            'dosing_count'              => 'nullable|integer|between:0,65535',
            'error_message'             => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'validation_error',
                'message' => 'Payload rejected.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $tz   = config('app.timezone', 'Asia/Jakarta');

        $recordedAt = Carbon::parse($data['recorded_at'], $tz)->setTimezone($tz)->floorSecond();

        $existing = FlowmeterReading::where('recorded_at', $recordedAt)->first();
        if ($existing) {
            return response()->json([
                'status' => 'duplicate_ignored',
                'id'     => $existing->id,
            ], 200);
        }

        $decodedM3 = null;
        $decodedLiters = null;
        $decoderVersion = null;

        if (isset($data['raw_registers_totalizer']) && is_array($data['raw_registers_totalizer'])) {
            $decoded = $decoder->decode(array_map('intval', $data['raw_registers_totalizer']));
            if ($decoded['valid']) {
                $decodedM3 = round($decoded['m3'], 6);
                $decodedLiters = round($decoded['liters'], 4);
                $decoderVersion = self::DECODER_VERSION;
            }
        }

        try {
            $row = FlowmeterReading::create([
                'recorded_at'              => $recordedAt,
                'raw_registers_totalizer'  => $data['raw_registers_totalizer'] ?? null,
                'decoded_totalizer_m3'     => $decodedM3,
                'decoded_totalizer_liters' => $decodedLiters,
                'decoder_version'          => $decoderVersion,
                'dosing_count'             => $data['dosing_count'] ?? null,
                'communication_status'     => $data['communication_status'],
                'error_message'            => $data['error_message'] ?? null,
            ]);
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || ($e->errorInfo[1] ?? null) == 1062) {
                return response()->json(['status' => 'duplicate_ignored'], 200);
            }
            Log::error('Flowmeter ingestion DB error', ['error' => $e->getMessage()]);
            return response()->json(['status' => 'error', 'message' => 'Database error.'], 500);
        }

        return response()->json([
            'status'      => 'success',
            'id'          => $row->id,
            'recorded_at' => $recordedAt->toDateTimeString(),
        ], 201);
    }
}
