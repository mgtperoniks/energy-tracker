<?php

namespace App\Services;

use App\Models\FlowmeterReading;
use Carbon\Carbon;

class FlowmeterConsumptionService
{
    /**
     * Calculate period consumption from valid decoded totalizer snapshots.
     *
     * @return array{status: string, liters: float|null, m3: float|null, samples: int}
     */
    public function calculatePeriod(Carbon $start, Carbon $end): array
    {
        $readings = FlowmeterReading::where('communication_status', 'OK')
            ->whereNotNull('decoded_totalizer_liters')
            ->whereBetween('recorded_at', [$start, $end])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get(['decoded_totalizer_liters']);

        $count = $readings->count();
        if ($count < 2) {
            return [
                'status'  => 'INSUFFICIENT_DATA',
                'liters'  => null,
                'm3'      => null,
                'samples' => $count,
            ];
        }

        $first = (float) $readings->first()->decoded_totalizer_liters;
        $last  = (float) $readings->last()->decoded_totalizer_liters;

        if ($last < $first) {
            return [
                'status'  => 'RESET_OR_ROLLOVER_DETECTED',
                'liters'  => null,
                'm3'      => null,
                'samples' => $count,
            ];
        }

        $liters = round($last - $first, 4);

        return [
            'status'  => 'VALID',
            'liters'  => $liters,
            'm3'      => round($liters / 1000.0, 6),
            'samples' => $count,
        ];
    }

    /**
     * Build one-row-per-date daily summary for Non-Detail report mode.
     *
     * @return array<int, array{date_iso: string, date_label: string, status: string, closing_totalizer_liters: float|null, daily_consumption_liters: float|null, keterangan: string}>
     */
    public function buildDailySummary(Carbon $startDate, Carbon $endDate, string $tz = 'Asia/Jakarta'): array
    {
        $baseline = FlowmeterReading::where('communication_status', 'OK')
            ->whereNotNull('decoded_totalizer_liters')
            ->where('recorded_at', '<', $startDate)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first(['recorded_at', 'decoded_totalizer_liters']);

        $prevClosing = $baseline ? (float) $baseline->decoded_totalizer_liters : null;
        $prevClosingDate = $baseline ? $baseline->recorded_at->copy()->timezone($tz)->startOfDay() : null;

        $readings = FlowmeterReading::where('communication_status', 'OK')
            ->whereNotNull('decoded_totalizer_liters')
            ->whereBetween('recorded_at', [$startDate, $endDate])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get(['recorded_at', 'decoded_totalizer_liters']);

        $lastByDate = [];
        foreach ($readings as $row) {
            $dateKey = $row->recorded_at->copy()->timezone($tz)->toDateString();
            $lastByDate[$dateKey] = (float) $row->decoded_totalizer_liters;
        }

        $cursor = $startDate->copy()->timezone($tz)->startOfDay();
        $lastDay = $endDate->copy()->timezone($tz)->startOfDay();
        $summary = [];

        while ($cursor->lte($lastDay)) {
            $dateKey = $cursor->toDateString();
            $dateLabel = $cursor->format('d M Y');

            if (!array_key_exists($dateKey, $lastByDate)) {
                $summary[] = [
                    'date_iso'                 => $dateKey,
                    'date_label'               => $dateLabel,
                    'status'                   => 'NO_DATA',
                    'closing_totalizer_liters' => null,
                    'daily_consumption_liters' => null,
                    'keterangan'               => '—',
                ];
                $cursor->addDay();
                continue;
            }

            $closing = $lastByDate[$dateKey];
            if ($prevClosing === null) {
                $status = 'OK';
                $consumption = null;
            } elseif ($closing < $prevClosing) {
                $status = 'RESET_OR_ROLLOVER_DETECTED';
                $consumption = null;
            } elseif ($prevClosingDate === null || !$prevClosingDate->copy()->addDay()->equalTo($cursor)) {
                $status = 'INCOMPLETE_INTERVAL';
                $consumption = null;
            } else {
                $status = 'OK';
                $consumption = round($closing - $prevClosing, 4);
            }

            $summary[] = [
                'date_iso'                 => $dateKey,
                'date_label'               => $dateLabel,
                'status'                   => $status,
                'closing_totalizer_liters' => round($closing, 4),
                'daily_consumption_liters' => $consumption,
                'keterangan'               => '—',
            ];

            $prevClosing = $closing;
            $prevClosingDate = $cursor->copy();
            $cursor->addDay();
        }

        return $summary;
    }

    /**
     * Calculate running consumption for dashboard cards (Today / Month) using
     * Latest Valid Totalizer minus Period Baseline, with safe post-reset tracking.
     *
     * @return array{status: string, liters: float|null, m3: float|null, is_stale: bool, reason: string|null, since_reset: float|null}
     */
    public function calculateRunningConsumption(Carbon $periodStart, Carbon $now, string $tz = 'Asia/Jakarta'): array
    {
        $periodReadings = FlowmeterReading::where('communication_status', 'OK')
            ->whereNotNull('decoded_totalizer_liters')
            ->whereBetween('recorded_at', [$periodStart, $now])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get(['id', 'recorded_at', 'decoded_totalizer_liters', 'decoder_version']);

        if ($periodReadings->isEmpty()) {
            return [
                'status'      => 'NO_DATA',
                'liters'      => null,
                'm3'          => null,
                'is_stale'    => false,
                'reason'      => 'Belum ada data valid',
                'since_reset' => null,
            ];
        }

        $firstInPeriod = $periodReadings->first();
        $latestValid   = $periodReadings->last();

        $latestOverall = FlowmeterReading::whereBetween('recorded_at', [$periodStart, $now])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first(['id']);

        $isStale = $latestOverall !== null && $latestOverall->id !== $latestValid->id;

        // Detect any reset or decoder change inside the period
        $lastResetReading = null;
        $prevVal = (float) $firstInPeriod->decoded_totalizer_liters;
        $prevDec = $firstInPeriod->decoder_version;
        foreach ($periodReadings as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $curVal = (float) $row->decoded_totalizer_liters;
            if ($curVal < $prevVal || $row->decoder_version !== $prevDec) {
                $lastResetReading = $row;
            }
            $prevVal = $curVal;
            $prevDec = $row->decoder_version;
        }

        $baseline = FlowmeterReading::where('communication_status', 'OK')
            ->whereNotNull('decoded_totalizer_liters')
            ->where('recorded_at', '<', $periodStart)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first(['id', 'recorded_at', 'decoded_totalizer_liters', 'decoder_version']);

        if ($lastResetReading !== null) {
            $sinceReset = round(max(0.0, (float) $latestValid->decoded_totalizer_liters - (float) $lastResetReading->decoded_totalizer_liters), 4);
            $resetLabel = $lastResetReading->recorded_at->copy()->timezone($tz)->format('d M Y, H:i') . ' WIB';

            if (!$baseline) {
                return [
                    'status'      => 'NO_BASELINE',
                    'liters'      => null,
                    'm3'          => null,
                    'is_stale'    => $isStale,
                    'reason'      => 'Baseline awal periode tidak tersedia',
                    'since_reset' => $sinceReset,
                ];
            }

            return [
                'status'      => 'RESET_IN_PERIOD',
                'liters'      => $sinceReset,
                'm3'          => round($sinceReset / 1000.0, 6),
                'is_stale'    => $isStale,
                'reason'      => 'Sejak reset ' . $resetLabel,
                'since_reset' => $sinceReset,
            ];
        }

        if (!$baseline) {
            return [
                'status'      => 'NO_BASELINE',
                'liters'      => null,
                'm3'          => null,
                'is_stale'    => $isStale,
                'reason'      => 'Baseline awal periode tidak tersedia',
                'since_reset' => null,
            ];
        }

        if ($baseline->decoder_version !== $latestValid->decoder_version) {
            return [
                'status'      => 'SCALE_OR_DECODER_MISMATCH',
                'liters'      => null,
                'm3'          => null,
                'is_stale'    => $isStale,
                'reason'      => 'Baseline tidak valid (perbedaan decoder)',
                'since_reset' => null,
            ];
        }

        $latestVal = (float) $latestValid->decoded_totalizer_liters;
        $baseVal   = (float) $baseline->decoded_totalizer_liters;

        if ($latestVal < $baseVal) {
            $sinceReset = round(max(0.0, $latestVal - (float) $firstInPeriod->decoded_totalizer_liters), 4);
            $resetLabel = $firstInPeriod->recorded_at->copy()->timezone($tz)->format('d M Y, H:i') . ' WIB';

            return [
                'status'      => 'RESET_IN_PERIOD',
                'liters'      => $sinceReset,
                'm3'          => round($sinceReset / 1000.0, 6),
                'is_stale'    => $isStale,
                'reason'      => 'Sejak reset ' . $resetLabel,
                'since_reset' => $sinceReset,
            ];
        }

        $liters = round($latestVal - $baseVal, 4);

        return [
            'status'      => 'VALID',
            'liters'      => $liters,
            'm3'          => round($liters / 1000.0, 6),
            'is_stale'    => $isStale,
            'reason'      => null,
            'since_reset' => null,
        ];
    }
}
