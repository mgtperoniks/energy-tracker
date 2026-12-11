<?php

namespace App\Http\Controllers;

use App\Models\FlowmeterReading;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FlowmeterController extends Controller
{
    public function index(Request $request)
    {
        $tz     = config('app.timezone', 'Asia/Jakarta');
        $period = $request->query('period', 'last_7_days');
        $from   = $request->query('from');
        $to     = $request->query('to');

        // Overview stats
        $latest = FlowmeterReading::orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $latestError = FlowmeterReading::where('communication_status', '!=', 'OK')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $successCount = FlowmeterReading::where('communication_status', 'OK')->count();
        $failedCount  = FlowmeterReading::where('communication_status', '!=', 'OK')->count();

        // Date range filter for history
        [$startDate, $endDate] = $this->resolveDateRange($period, $from, $to, $tz);

        $history = FlowmeterReading::whereBetween('recorded_at', [$startDate, $endDate])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('flowmeter', compact(
            'latest',
            'latestError',
            'successCount',
            'failedCount',
            'history',
            'period',
            'from',
            'to'
        ));
    }

    private function resolveDateRange(string $period, ?string $from, ?string $to, string $tz): array
    {
        $now = Carbon::now($tz);

        return match ($period) {
            'today' => [Carbon::today($tz)->startOfDay(), $now],
            'last_30_days' => [$now->copy()->subDays(30)->startOfDay(), $now],
            'custom' => $this->parseCustomRange($from, $to, $tz, $now),
            default => [$now->copy()->subDays(7)->startOfDay(), $now],
        };
    }

    private function parseCustomRange(?string $from, ?string $to, string $tz, Carbon $now): array
    {
        if ($from && $to) {
            try {
                $start = Carbon::parse($from, $tz)->startOfDay();
                $end   = Carbon::parse($to, $tz)->endOfDay();
                if ($start->lte($end)) {
                    return [$start, $end];
                }
            } catch (\Exception $e) {
                // Fallback to last 7 days if invalid
            }
        }

        return [$now->copy()->subDays(7)->startOfDay(), $now];
    }
}
