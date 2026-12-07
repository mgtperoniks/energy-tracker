<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Thermocouple Measurement Report</title>
    <style>
        @page { margin: 10mm 12mm 15mm 12mm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 1.5px solid #00628c; padding-bottom: 4px; margin-bottom: 10px; }
        .header h1 { color: #00628c; margin: 0; font-size: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        .header p { margin: 2px 0 0 0; color: #64748b; font-size: 8.5px; }
        .info-table { width: 100%; margin-bottom: 8px; }
        .info-table td { padding: 1px 0; font-size: 8.5px; }
        .label { font-weight: bold; color: #475569; width: 95px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary td { border: 1px solid #e2e8f0; padding: 5px 6px; text-align: center; }
        .summary .k { font-size: 7px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .summary .v { font-size: 12px; font-weight: bold; }
        .warn { background: #fff7ed; border: 1px solid #fdba74; color: #9a3412; padding: 4px 6px; margin-bottom: 8px; font-size: 8px; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background-color: #00628c; color: #fff; padding: 4px 6px; text-align: left; text-transform: uppercase; font-size: 7.5px; }
        table.data-table td { padding: 3.5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 8.5px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; height: 20px; font-size: 7.5px; text-align: center; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Thermocouple Measurement Report</h1>
        <p>Peroni Karya Sentra Energy Tracker</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Date Range:</td>
            <td>{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</td>
            <td class="label" style="text-align: right">Generated At:</td>
            <td style="text-align: right">{{ now()->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
        </tr>
        <tr>
            <td class="label">Valid Range:</td>
            <td>1500 - 1800 °C</td>
            <td class="label" style="text-align: right"></td>
            <td style="text-align: right"></td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td><div class="k">Total Measurements</div><div class="v">{{ number_format($summary['count']) }}</div></td>
            <td><div class="k">Min (°C)</div><div class="v">{{ $summary['min'] ?? '-' }}</div></td>
            <td><div class="k">Max (°C)</div><div class="v">{{ $summary['max'] ?? '-' }}</div></td>
            <td><div class="k">Avg (°C)</div><div class="v">{{ $summary['avg'] !== null ? number_format($summary['avg'], 1) : '-' }}</div></td>
        </tr>
    </table>

    @if($truncated)
        <div class="warn">PDF dibatasi {{ number_format($reports->count()) }} baris pertama dari {{ number_format($summary['count']) }} data. Gunakan Excel untuk data lengkap.</div>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 35px">No</th>
                <th>Date</th>
                <th>Time</th>
                <th class="text-right">Temperature (°C)</th>
                <th class="text-right">Gun Info</th>
                <th>No Tuang</th>
                <th>No Dapur</th>
                <th>Shift</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->measured_at->format('d M Y') }}</td>
                    <td>{{ $row->measured_at->format('H:i:s') }}</td>
                    <td class="text-right font-bold">{{ $row->temperature_raw }}</td>
                    <td class="text-right">{{ $row->gun_number !== null ? 'Gun #' . $row->gun_number : '-' }}</td>
                    <td>{{ $row->pour_number !== null ? 'Tuang ' . $row->pour_number : '—' }}</td>
                    <td>{{ $row->furnace_number !== null ? 'Dapur ' . $row->furnace_number : '—' }}</td>
                    <td>{{ $row->shift_number !== null ? 'Shift ' . $row->shift_number : '—' }}</td>
                    <td>{{ $row->description ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Peroni Karya Sentra — Thermocouple Measurement Logging</div>
</body>
</html>
