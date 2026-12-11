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
}
