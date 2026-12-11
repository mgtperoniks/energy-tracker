<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>MFO Flowmeter Monitoring Report</title>
    <style>
        @page { margin: 10mm 12mm 15mm 12mm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 1.5px solid #00628c; padding-bottom: 4px; margin-bottom: 8px; }
        .header h1 { color: #00628c; margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
        .header p { margin: 2px 0 0 0; color: #64748b; font-size: 8px; }
        .info-table { width: 100%; margin-bottom: 8px; }
        .info-table td { padding: 1px 0; font-size: 8px; }
        .label { font-weight: bold; color: #475569; width: 90px; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background-color: #00628c; color: #fff; padding: 4px 5px; text-align: left; text-transform: uppercase; font-size: 7px; }
        table.data-table td { padding: 3px 5px; border-bottom: 1px solid #e2e8f0; font-size: 8px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; height: 18px; font-size: 7px; text-align: center; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 3px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MFO Flowmeter Monitoring Report</h1>
        <p>Peroni Karya Sentra Energy Tracker — Gateway 10.88.8.17:502 (Slave ID 1, FC03)</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Period:</td>
            <td>{{ $startDate->format('d M Y H:i') }} - {{ $endDate->format('d M Y H:i') }} WIB</td>
            <td class="label" style="text-align: right">Generated At:</td>
            <td style="text-align: right">{{ now()->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28px">No</th>
                <th>Timestamp (WIB)</th>
                <th>Status</th>
                <th class="text-right">Totalizer (m³)</th>
                <th class="text-right">Totalizer (L)</th>
                <th class="text-right">Dosing</th>
                <th class="text-right">40001</th>
                <th class="text-right">40002</th>
                <th class="text-right">40003</th>
                <th class="text-right">40004</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $row)
                @php $regs = is_array($row->raw_registers_totalizer) ? $row->raw_registers_totalizer : null; @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->recorded_at->format('d M Y H:i:s') }}</td>
                    <td>{{ $row->communication_status }}</td>
                    <td class="text-right font-bold">{{ $row->decoded_totalizer_m3 !== null ? number_format($row->decoded_totalizer_m3, 4) : '—' }}</td>
                    <td class="text-right font-bold">{{ $row->decoded_totalizer_liters !== null ? number_format($row->decoded_totalizer_liters, 2) : '—' }}</td>
                    <td class="text-right">{{ $row->dosing_count !== null ? $row->dosing_count : 'NULL' }}</td>
                    <td class="text-right">{{ $regs[0] ?? 'NULL' }}</td>
                    <td class="text-right">{{ $regs[1] ?? 'NULL' }}</td>
                    <td class="text-right">{{ $regs[2] ?? 'NULL' }}</td>
                    <td class="text-right">{{ $regs[3] ?? 'NULL' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Peroni Karya Sentra — MFO Flowmeter Monitoring</div>
</body>
</html>
