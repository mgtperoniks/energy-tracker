<?php

namespace App\Http\Controllers;

use App\Exports\ThermocoupleReportExport;
use App\Models\ThermocoupleMeasurement;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ThermocoupleReportController extends Controller
{
    private const MAX_RANGE_DAYS   = 45;   // consistent with other Analytics reports
    private const PDF_ROW_LIMIT    = 3000; // ~45 days x 60 measurements/day
    private const CHART_POINT_CAP  = 500;  // keep browser chart lightweight

    public function index(Request $request)
    {
        [$startDate, $endDate] = $this->resolveFilters($request);

        if ($error = $this->validateRange($startDate, $endDate)) {
            $reports     = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 50);
            $summary     = ['count' => 0, 'min' => null, 'max' => null, 'avg' => null];
            $chartPoints = collect();

            return view('analytics.thermocouple', compact(
                'reports', 'startDate', 'endDate', 'summary', 'chartPoints'
            ))->withErrors(['date_range' => $error]);
        }

        $baseQuery   = $this->buildBaseQuery($startDate, $endDate);
        $summary     = $this->buildSummary(clone $baseQuery);
        $reports     = (clone $baseQuery)
            ->orderByDesc('measured_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $chartPoints = (clone $baseQuery)
            ->orderBy('measured_at')
            ->orderBy('id')
            ->limit(self::CHART_POINT_CAP)
            ->get(['measured_at', 'temperature_raw', 'gun_number'])
            ->map(fn ($row) => [
                'time' => $row->measured_at->format('d M H:i:s'),
                'temp' => (int) $row->temperature_raw,
                'gun'  => $row->gun_number,
            ]);

        return view('analytics.thermocouple', compact(
            'reports', 'startDate', 'endDate', 'summary', 'chartPoints'
        ));
    }

    public function update(Request $request, ThermocoupleMeasurement $measurement)
    {
        $validated = $request->validate([
            'pour_number'    => 'nullable|integer|between:1,30',
            'furnace_number' => 'nullable|integer|between:1,6',
            'shift_number'   => 'nullable|integer|between:1,3',
        ]);

        $measurement->update([
            'pour_number'    => $validated['pour_number'] ?? null,
            'furnace_number' => $validated['furnace_number'] ?? null,
            'shift_number'   => $validated['shift_number'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Informasi penuangan berhasil diperbarui.');
    }

    public function exportExcel(Request $request)
    {
        [$startDate, $endDate] = $this->resolveFilters($request);

        if ($error = $this->validateRange($startDate, $endDate)) {
            return redirect()->back()->withErrors(['date_range' => $error]);
        }

        $rows = $this->buildBaseQuery($startDate, $endDate)
            ->orderBy('measured_at')
            ->orderBy('id')
            ->get();
        $filename = 'thermocouple_measurement_report_' . now()->format('Ymd_Hi') . '.xlsx';

        return Excel::download(new ThermocoupleReportExport($rows), $filename);
    }

    public function exportPdf(Request $request)
    {
        [$startDate, $endDate] = $this->resolveFilters($request);

        if ($error = $this->validateRange($startDate, $endDate)) {
            return redirect()->back()->withErrors(['date_range' => $error]);
        }

        $baseQuery = $this->buildBaseQuery($startDate, $endDate);
        $summary   = $this->buildSummary(clone $baseQuery);
        $reports   = (clone $baseQuery)
            ->orderBy('measured_at')
            ->orderBy('id')
            ->limit(self::PDF_ROW_LIMIT)
            ->get();
        $truncated = $summary['count'] > self::PDF_ROW_LIMIT;

        $pdf = Pdf::loadView('exports.thermocouple_pdf', compact(
            'reports', 'startDate', 'endDate', 'summary', 'truncated'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream('thermocouple_measurement_report_' . now()->format('Ymd_Hi') . '.pdf');
    }

    // ------------------------------------------------------------------

    private function resolveFilters(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        return [
            $request->query('start_date', now($tz)->subDays(7)->toDateString()),
            $request->query('end_date', now($tz)->toDateString()),
        ];
    }

    private function validateRange($startDate, $endDate): ?string
    {
        try {
            $start = Carbon::parse($startDate);
            $end   = Carbon::parse($endDate);
        } catch (\Exception $e) {
            return 'Format tanggal tidak valid.';
        }

        if ($start->greaterThan($end)) {
            return 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
        }

        if ($start->diffInDays($end) > self::MAX_RANGE_DAYS) {
            return 'Maksimal rentang laporan adalah ' . self::MAX_RANGE_DAYS . ' hari.';
        }

        return null;
    }

    private function buildBaseQuery($startDate, $endDate)
    {
        $tz    = config('app.timezone', 'Asia/Jakarta');
        $start = Carbon::parse($startDate, $tz)->startOfDay();
        $end   = Carbon::parse($endDate, $tz)->endOfDay();

        return ThermocoupleMeasurement::query()
            ->whereBetween('measured_at', [$start, $end]);
    }

    private function buildSummary($query): array
    {
        $row = $query->reorder()->selectRaw(
            'COUNT(*) AS cnt, MIN(temperature_raw) AS tmin, MAX(temperature_raw) AS tmax, AVG(temperature_raw) AS tavg'
        )->first();

        return [
            'count' => (int) ($row->cnt ?? 0),
            'min'   => $row->tmin !== null ? (int) $row->tmin : null,
            'max'   => $row->tmax !== null ? (int) $row->tmax : null,
            'avg'   => $row->tavg !== null ? round((float) $row->tavg, 1) : null,
        ];
    }
}
