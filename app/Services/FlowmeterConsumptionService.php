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
}
