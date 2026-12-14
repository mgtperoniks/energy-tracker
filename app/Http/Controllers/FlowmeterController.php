<?php

namespace App\Http\Controllers;

use App\Exports\FlowmeterReportExport;
use App\Models\FlowmeterReading;
use App\Services\FlowmeterConsumptionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class FlowmeterController extends Controller
{
    public function index(Request $request, FlowmeterConsumptionService $consumptionService)
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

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

        $now = Carbon::now($tz);
        $todayConsumption = $consumptionService->calculateRunningConsumption(Carbon::today($tz)->startOfDay(), $now);
        $monthlyConsumption = $consumptionService->calculateRunningConsumption($now->copy()->startOfMonth()->startOfDay(), $now);

        // Date range filter for history
        [$startDate, $endDate, $startDateValue, $endDateValue, $period, $dateError] = $this->resolveFilterRange($request, $tz);
        $reportFormat = $request->query('report_format', 'detail') === 'daily_summary' ? 'daily_summary' : 'detail';

        $history = null;
        $dailySummary = [];

        if ($reportFormat === 'daily_summary') {
            $dailySummary = $consumptionService->buildDailySummary($startDate, $endDate, $tz);
        } else {
            $history = FlowmeterReading::whereBetween('recorded_at', [$startDate, $endDate])
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        }

        return view('flowmeter', compact(
            'latest',
            'latestError',
            'successCount',
            'failedCount',
            'todayConsumption',
            'monthlyConsumption',
            'history',
            'dailySummary',
            'reportFormat',
            'period',
            'startDateValue',
            'endDateValue',
            'dateError'
        ));
    }

    public function exportExcel(Request $request, FlowmeterConsumptionService $consumptionService)
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        [$startDate, $endDate] = $this->resolveFilterRange($request, $tz);
        $reportFormat = $request->query('report_format', 'detail') === 'daily_summary' ? 'daily_summary' : 'detail';

        if ($reportFormat === 'daily_summary') {
            $rows = collect($consumptionService->buildDailySummary($startDate, $endDate, $tz));
            $filename = 'mfo_flowmeter_daily_summary_' . now($tz)->format('Ymd_Hi') . '.xlsx';
        } else {
            $rows = FlowmeterReading::whereBetween('recorded_at', [$startDate, $endDate])
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->get(['id', 'recorded_at', 'communication_status', 'decoded_totalizer_liters']);
            $filename = 'mfo_flowmeter_detail_' . now($tz)->format('Ymd_Hi') . '.xlsx';
        }

        return Excel::download(new FlowmeterReportExport($rows, $reportFormat), $filename);
    }

    public function exportPdf(Request $request, FlowmeterConsumptionService $consumptionService)
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        [$startDate, $endDate] = $this->resolveFilterRange($request, $tz);
        $reportFormat = $request->query('report_format', 'detail') === 'daily_summary' ? 'daily_summary' : 'detail';

        if ($reportFormat === 'daily_summary') {
            $reports = collect($consumptionService->buildDailySummary($startDate, $endDate, $tz));
        } else {
            $reports = FlowmeterReading::whereBetween('recorded_at', [$startDate, $endDate])
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->limit(3000)
                ->get(['id', 'recorded_at', 'communication_status', 'decoded_totalizer_liters']);
        }

        $orientation = $reportFormat === 'daily_summary' ? 'portrait' : 'landscape';

        $pdf = Pdf::loadView('exports.flowmeter_pdf', compact('reports', 'startDate', 'endDate', 'reportFormat'))
            ->setPaper('a4', $orientation);

        return $pdf->stream('mfo_flowmeter_report_' . now($tz)->format('Ymd_Hi') . '.pdf');
    }

    private function resolveFilterRange(Request $request, string $tz): array
    {
        $now = Carbon::now($tz);
        $rawStart = $request->query('start_date', $request->query('from'));
        $rawEnd   = $request->query('end_date', $request->query('to'));
        $period   = $request->query('period');
        $dateError = null;

        if ($rawStart !== null || $rawEnd !== null || $period === 'custom') {
            $period = 'custom';
            if (empty($rawStart) || empty($rawEnd)) {
                $dateError = 'Start Date dan End Date wajib diisi untuk rentang tanggal kustom.';
                $start = $now->copy()->subDays(7)->startOfDay();
                $end   = $now;
                return [$start, $end, $rawStart ?? $start->toDateString(), $rawEnd ?? $end->toDateString(), $period, $dateError];
            }

            try {
                $start = Carbon::parse($rawStart, $tz)->startOfDay();
                $end   = Carbon::parse($rawEnd, $tz)->endOfDay();
                if ($start->gt($end)) {
                    $dateError = 'Start Date tidak boleh lebih besar dari End Date.';
                    $fallbackStart = $now->copy()->subDays(7)->startOfDay();
                    return [$fallbackStart, $now, $rawStart, $rawEnd, $period, $dateError];
                }
                return [$start, $end, $start->toDateString(), $end->toDateString(), $period, null];
            } catch (\Throwable $e) {
                $dateError = 'Format tanggal tidak valid.';
                $fallbackStart = $now->copy()->subDays(7)->startOfDay();
                return [$fallbackStart, $now, $rawStart, $rawEnd, $period, $dateError];
            }
        }

        $period = $period ?: 'last_7_days';
        [$start, $end] = match ($period) {
            'today' => [Carbon::today($tz)->startOfDay(), $now],
            'last_30_days' => [$now->copy()->subDays(30)->startOfDay(), $now],
            default => [$now->copy()->subDays(7)->startOfDay(), $now],
        };

        return [$start, $end, $start->toDateString(), $end->toDateString(), $period, null];
    }
}
