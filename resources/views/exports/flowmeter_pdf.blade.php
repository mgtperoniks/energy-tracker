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
            <td>{{ $startDate->format('d M Y H:i') }} - {{ $endDate->format('d M Y H:i') }} WIB ({{ ($reportFormat ?? 'detail') === 'daily_summary' ? 'Non-Detail / Daily Summary' : 'Detail' }})</td>
            <td class="label" style="text-align: right">Generated At:</td>
            <td style="text-align: right">{{ now()->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
        </tr>
    </table>

    <table class="data-table">
        @if(($reportFormat ?? 'detail') === 'daily_summary')
            <thead>
                <tr>
                    <th style="width: 28px">No</th>
                    <th>Date (WIB)</th>
                    <th>Status</th>
                    <th class="text-right">Closing Totalizer (L)</th>
                    <th class="text-right">Daily Consumption (L)</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row['date_label'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td class="text-right font-bold">{{ $row['closing_totalizer_liters'] !== null ? number_format($row['closing_totalizer_liters'], 2) : '—' }}</td>
                        <td class="text-right font-bold">{{ $row['daily_consumption_liters'] !== null ? number_format($row['daily_consumption_liters'], 2) : '—' }}</td>
                        <td>{{ $row['keterangan'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No records found.</td>
                    </tr>
                @endforelse
            </tbody>
        @else
            <thead>
                <tr>
                    <th style="width: 28px">No</th>
                    <th>Timestamp (WIB)</th>
                    <th>Status</th>
                    <th class="text-right">Totalizer (L)</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->recorded_at->format('d M Y H:i:s') }}</td>
                        <td>{{ $row->communication_status }}</td>
                        <td class="text-right font-bold">{{ $row->decoded_totalizer_liters !== null ? number_format($row->decoded_totalizer_liters, 2) : '—' }}</td>
                        <td>—</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">No records found.</td>
                    </tr>
                @endforelse
            </tbody>
        @endif
    </table>

    <div class="footer">Peroni Karya Sentra — MFO Flowmeter Monitoring</div>
</body>
</html>
