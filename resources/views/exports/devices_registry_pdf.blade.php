<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Device Communication Registry — PT Peroni Karya Sentra</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 8mm 8mm 12mm 8mm;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 7.5pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }

        /* Header Document */
        .doc-header {
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 6px;
        }

        .company-name {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000;
        }

        .doc-title {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 1px;
            letter-spacing: 0.3px;
        }

        .doc-subtitle {
            font-size: 7.5pt;
            color: #333;
            margin-top: 1px;
        }

        /* Metadata & Filter Bar */
        .meta-table {
            width: 100%;
            margin-bottom: 6px;
            font-size: 7pt;
            border-collapse: collapse;
        }

        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
        }

        .meta-label {
            font-weight: bold;
            color: #000;
            width: 95px;
        }

        /* Inventory Table */
        table.inventory-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        table.inventory-table th {
            background-color: #f0f0f0;
            color: #000;
            border: 1px solid #444;
            padding: 4px 3px;
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
        }

        table.inventory-table td {
            border: 1px solid #666;
            padding: 4px 3px;
            font-size: 6.8pt;
            vertical-align: middle;
            line-height: 1.15;
        }

        /* Alignments & Typo */
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-mono { font-family: 'Courier', monospace; font-size: 7pt; }
        .font-bold { font-weight: bold; }
        .text-muted { color: #555; }
        .text-italic { font-style: italic; }

        /* Checklist boxes */
        .chk-box {
            display: inline-block;
            width: 7px;
            height: 7px;
            border: 1px solid #000;
            margin-right: 2px;
            vertical-align: -1px;
        }

        .check-group {
            font-size: 5.8pt;
            line-height: 1.35;
            white-space: nowrap;
        }

        /* Footer & Pagination */
        .footer {
            position: fixed;
            bottom: -8mm;
            left: 0;
            right: 0;
            height: 14px;
            font-size: 6.5pt;
            color: #444;
            border-top: 0.5px solid #888;
            padding-top: 2px;
        }

        .footer-left {
            float: left;
        }

        .footer-right {
            float: right;
        }

        .page-num:before {
            content: counter(page);
        }

        /* Sign-off Box */
        .signoff-box {
            margin-top: 12px;
            page-break-inside: avoid;
            width: 100%;
        }

        .signoff-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signoff-cell {
            width: 33.33%;
            border: 1px solid #888;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 6.8pt;
        }

        .signoff-role {
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 0.5px solid #bbb;
            padding-bottom: 3px;
            margin-bottom: 25px;
        }

        .signoff-line {
            border-top: 1px solid #000;
            margin-top: 30px;
            padding-top: 2px;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="doc-header">
        <table style="width: 100%;">
            <tr>
                <td style="vertical-align: top;">
                    <div class="company-name">PT Peroni Karya Sentra</div>
                    <div class="doc-title">Device Communication Registry</div>
                    <div class="doc-subtitle">Lembar Inventarisasi dan Formulir Pemeriksaan Fisik Lapangan</div>
                </td>
                <td style="vertical-align: top; text-align: right;">
                    <div style="font-size: 7.5pt; font-weight: bold; text-transform: uppercase;">Sistem Manajemen Energi</div>
                    <div style="font-size: 6.8pt; color: #444;">Dokumen Kontrol Teknis — Form REV-01</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Metadata Information Bar -->
    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <span class="meta-label">Tanggal Cetak:</span> {{ $printedAt->format('d/m/Y H:i') }} WIB &nbsp;|&nbsp;
                <span class="meta-label">Total Unit:</span> <strong>{{ $totalCount }} perangkat</strong>
            </td>
            <td style="width: 50%; text-align: right;">
                <span class="meta-label">Filter Terpasang:</span> {{ $filterSummary }}
            </td>
        </tr>
    </table>

    <!-- Inventory & Inspection Checklist Table -->
    <table class="inventory-table">
        <thead>
            <tr>
                <th style="width: 2.5%;">No</th>
                <th style="width: 15%; text-align: left;">Device Name & Machine</th>
                <th style="width: 8%;">Type</th>
                <th style="width: 9%;">Gateway IP</th>
                <th style="width: 8%;">RS485 Bus</th>
                <th style="width: 4.5%;">Slave ID</th>
                <th style="width: 6%;">Baudrate</th>
                <th style="width: 5%;">Parity</th>
                <th style="width: 3.5%;">Data</th>
                <th style="width: 3.5%;">Stop</th>
                <th style="width: 4.5%;">Polling</th>
                <th style="width: 7.5%;">Status Verifikasi</th>
                <th style="width: 10%;">Pemeriksaan Lapangan</th>
                <th style="width: 13%;">Catatan Teknisi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($devices as $index => $device)
                @php
                    $bus = $device->rs485Bus;
                    $gateway = $bus?->gateway;
                    
                    // Device type label
                    $typeLabel = match($device->type) {
                        'power_meter' => 'Power Meter',
                        'temperature_sensor' => 'Sensor Suhu (SHT40)',
                        'humidity_sensor' => 'Sensor Kelembaban',
                        default => ($device->type ?: 'Power Meter')
                    };

                    // Actual serial parameters (Never assume SOP as actual)
                    $actualBaud = $bus ? ($bus->baudrate ? number_format($bus->baudrate, 0, '', '') : 'NOT VERIFIED') : '-';
                    $actualParity = $bus ? (($bus->parity && $bus->parity !== 'UNKNOWN') ? $bus->parity : 'UNKNOWN') : '-';
                    $actualDataBits = $bus ? ($bus->data_bits ?? '-') : '-';
                    $actualStopBits = $bus ? ($bus->stop_bits ?? '-') : '-';
                @endphp
                <tr>
                    <!-- 1. No -->
                    <td class="text-center font-mono">{{ $index + 1 }}</td>

                    <!-- 2. Device Name & Machine -->
                    <td>
                        <span class="font-bold">{{ $device->name }}</span>
                        @if($device->machine)
                            <br><span style="font-size: 5.8pt; color: #333;">Mesin: {{ $device->machine->code }} ({{ $device->machine->name }})</span>
                        @else
                            <br><span style="font-size: 5.5pt; color: #777; font-style: italic;">Unlinked Machine</span>
                        @endif
                        @if($device->serial_number)
                            <br><span style="font-size: 5.5pt; color: #555;">SN: {{ $device->serial_number }}</span>
                        @endif
                    </td>

                    <!-- 3. Device Type -->
                    <td class="text-center">{{ $typeLabel }}</td>

                    <!-- 4. Gateway IP -->
                    <td class="text-center">
                        @if($gateway)
                            <span class="font-mono font-bold">{{ $gateway->ip_address }}</span>
                            <br><span style="font-size: 5.5pt; color: #444;">{{ $gateway->name }}</span>
                        @else
                            <span class="text-muted text-italic">Unassigned</span>
                        @endif
                    </td>

                    <!-- 5. RS485 Bus -->
                    <td class="text-center">
                        @if($bus)
                            <span>{{ $bus->bus_name }}</span>
                        @else
                            <span class="text-muted text-italic">Unassigned</span>
                        @endif
                    </td>

                    <!-- 6. Modbus Slave ID -->
                    <td class="text-center font-mono font-bold" style="font-size: 8pt;">
                        {{ $device->slave_id ?? '-' }}
                    </td>

                    <!-- 7. Baudrate -->
                    <td class="text-center font-mono">
                        @if($actualBaud === 'NOT VERIFIED')
                            <span style="font-size: 5.5pt; color: #555;">NOT VERIFIED</span>
                        @else
                            {{ $actualBaud }}
                        @endif
                    </td>

                    <!-- 8. Parity -->
                    <td class="text-center font-mono">
                        @if($actualParity === 'UNKNOWN')
                            <span style="font-size: 5.5pt; color: #555;">UNKNOWN</span>
                        @else
                            {{ $actualParity }}
                        @endif
                    </td>

                    <!-- 9. Data Bits -->
                    <td class="text-center font-mono">{{ $actualDataBits }}</td>

                    <!-- 10. Stop Bits -->
                    <td class="text-center font-mono">{{ $actualStopBits }}</td>

                    <!-- 11. Polling Interval -->
                    <td class="text-center font-mono">{{ $device->polling_interval ?? 60 }}s</td>

                    <!-- 12. Verification Status -->
                    <td class="text-center">
                        @if($device->verification_status === 'VERIFIED')
                            <span class="font-bold">VERIFIED</span>
                        @else
                            <span class="text-muted">NOT VERIFIED</span>
                        @endif
                    </td>

                    <!-- 13. Hasil Pemeriksaan Lapangan (Checkboxes) -->
                    <td>
                        <div class="check-group">
                            <span class="chk-box"></span> Sesuai<br>
                            <span class="chk-box"></span> Tidak Sesuai<br>
                            <span class="chk-box"></span> Belum Diperiksa
                        </div>
                    </td>

                    <!-- 14. Catatan Teknisi (Ruang Tulis Tangan) -->
                    <td style="height: 28px;">
                        <!-- Ruang kosong bergaris untuk catatan teknisi -->
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="14" class="text-center" style="padding: 15px; color: #777;">
                        Tidak ada data perangkat yang cocok dengan kriteria filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Field Sign-Off Block -->
    <div class="signoff-box">
        <table class="signoff-table">
            <tr>
                <td class="signoff-cell">
                    <div class="signoff-role">Teknisi Pelaksana Pemeriksaan</div>
                    <div style="font-size: 6.2pt; color: #555; margin-bottom: 22px;">Memeriksa fisik unit, kabel RS485, dan Slave ID:</div>
                    <div class="signoff-line">Nama & Tanda Tangan: _____________________</div>
                    <div style="font-size: 6pt; margin-top: 3px;">Tanggal Pemeriksaan: ____ / ____ / 2026</div>
                </td>
                <td class="signoff-cell">
                    <div class="signoff-role">Supervisor Maintenance / Electrical</div>
                    <div style="font-size: 6.2pt; color: #555; margin-bottom: 22px;">Memvalidasi kesesuaian data lapangan dengan SOP:</div>
                    <div class="signoff-line">Nama & Tanda Tangan: _____________________</div>
                    <div style="font-size: 6pt; margin-top: 3px;">Tanggal Verifikasi: ____ / ____ / 2026</div>
                </td>
                <td class="signoff-cell">
                    <div class="signoff-role">Catatan Verifikasi / Follow-up</div>
                    <div style="font-size: 6.2pt; color: #555;">Tindakan perbaikan yang diperlukan:</div>
                    <div style="height: 40px; border-bottom: 0.5px dotted #aaa; margin-top: 5px;"></div>
                    <div style="height: 15px; border-bottom: 0.5px dotted #aaa; margin-top: 5px;"></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Footer with Page Number -->
    <div class="footer">
        <div class="footer-left">
            PT Peroni Karya Sentra — Energy Tracker Device Communication Registry — Dokumen Lapangan Resmi
        </div>
        <div class="footer-right">
            Halaman <span class="page-num"></span>
        </div>
        <div style="clear: both;"></div>
    </div>

</body>
</html>
