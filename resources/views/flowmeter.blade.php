@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-4 md:p-6 max-w-7xl mx-auto">

        <!-- COMPACT HEADER WITH EXPORT BUTTONS -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 mb-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-on-surface">MFO Flowmeter Monitoring</h1>
                <p class="text-on-surface-variant text-xs mt-0.5">Slave ID 1 • Gateway 10.88.8.17:502 • Modbus FC03</p>
            </div>
            <div class="flex items-center gap-2">
                @php
                    $hasExportData = $reportFormat === 'daily_summary' ? !empty($dailySummary) : ($history && $history->isNotEmpty());
                @endphp
                @if($hasExportData)
                    <a id="fm-export-excel" href="{{ route('monitoring.flowmeter.export.excel', ['period' => $period, 'start_date' => $startDateValue, 'end_date' => $endDateValue, 'report_format' => $reportFormat]) }}" class="px-3 py-1.5 bg-secondary text-on-secondary font-bold rounded-md hover:bg-secondary/90 transition-colors flex items-center gap-1.5 text-xs shadow-sm">
                        <span class="material-symbols-outlined text-sm">download</span> Export Excel
                    </a>
                    <a id="fm-export-pdf" href="{{ route('monitoring.flowmeter.export.pdf', ['period' => $period, 'start_date' => $startDateValue, 'end_date' => $endDateValue, 'report_format' => $reportFormat]) }}" target="_blank" class="px-3 py-1.5 bg-error text-on-error font-bold rounded-md hover:bg-error/90 transition-colors flex items-center gap-1.5 text-xs shadow-sm">
                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span> Export PDF
                    </a>
                @else
                    <button type="button" disabled class="px-3 py-1.5 bg-surface-container-high text-outline font-bold rounded-md cursor-not-allowed flex items-center gap-1.5 text-xs opacity-50">
                        <span class="material-symbols-outlined text-sm">download</span> Export Excel
                    </button>
                    <button type="button" disabled class="px-3 py-1.5 bg-surface-container-high text-outline font-bold rounded-md cursor-not-allowed flex items-center gap-1.5 text-xs opacity-50">
                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span> Export PDF
                    </button>
                @endif
            </div>
        </div>

        <!-- COMPACT SUMMARY CARDS -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div class="bg-surface-container-lowest p-3 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Status & Last Read</div>
                <div class="mt-1 flex items-center gap-2">
                    @if($latest && $latest->communication_status === 'OK')
                        <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-black uppercase">OK</span>
                    @elseif($latest)
                        <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-[10px] font-black uppercase">{{ $latest->communication_status }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-surface-container-high text-outline text-[10px] font-black uppercase">NO DATA</span>
                    @endif
                    <span class="text-[11px] font-mono text-on-surface-variant">{{ $latest ? $latest->recorded_at->format('d M H:i') : '-' }}</span>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-3 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Dosing Count (40025)</div>
                <div class="text-xl font-black text-primary mono-value mt-0.5">
                    {{ $latest && $latest->dosing_count !== null ? number_format($latest->dosing_count) : 'NULL' }}
                </div>
            </div>

            <div class="bg-surface-container-lowest p-3 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Cumulative Totalizer</div>
                <div class="text-base font-black text-primary mono-value mt-0.5">
                    {{ $latest && $latest->decoded_totalizer_m3 !== null ? number_format($latest->decoded_totalizer_m3, 4) . ' m³' : '—' }}
                    <span class="text-xs font-bold text-on-surface ml-1">({{ $latest && $latest->decoded_totalizer_liters !== null ? number_format($latest->decoded_totalizer_liters, 2) . ' L' : '—' }})</span>
                </div>
                <div class="text-[10px] text-on-surface-variant font-mono">{{ $latest?->decoder_version ?? '—' }}</div>
            </div>

            <div class="bg-surface-container-lowest p-3 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Consumption (Today / Month)</div>
                <div class="text-xs font-black text-on-surface mono-value mt-0.5">
                    Today: {{ in_array($todayConsumption['status'], ['VALID', 'RESET_IN_PERIOD'], true) ? number_format($todayConsumption['liters'], 2) . ' L' : '—' }}
                    @if(!empty($todayConsumption['is_stale']) && in_array($todayConsumption['status'], ['VALID', 'RESET_IN_PERIOD'], true))
                        <span class="text-[10px] font-normal text-outline">(data terakhir)</span>
                    @endif
                    @if(!empty($todayConsumption['reason']))
                        <span class="text-[10px] font-normal text-outline">({{ $todayConsumption['reason'] }})</span>
                    @endif
                </div>
                <div class="text-xs font-black text-secondary mono-value">
                    Month: {{ in_array($monthlyConsumption['status'], ['VALID', 'RESET_IN_PERIOD'], true) ? number_format($monthlyConsumption['liters'], 2) . ' L' : '—' }}
                    @if(!empty($monthlyConsumption['is_stale']) && in_array($monthlyConsumption['status'], ['VALID', 'RESET_IN_PERIOD'], true))
                        <span class="text-[10px] font-normal text-outline">(data terakhir)</span>
                    @endif
                    @if(!empty($monthlyConsumption['reason']))
                        <span class="text-[10px] font-normal text-outline">({{ $monthlyConsumption['reason'] }})</span>
                    @endif
                    @if($monthlyConsumption['status'] === 'NO_BASELINE' && $monthlyConsumption['since_reset'] !== null)
                        <div class="text-[10px] font-normal text-on-surface-variant mt-0.5">Konsumsi sejak reset: {{ number_format($monthlyConsumption['since_reset'], 2) }} L</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- COMPACT FILTER BAR -->
        <div class="bg-surface-container-lowest p-3 rounded-lg shadow-sm border border-surface-container-low mb-4">
            @if(!empty($dateError))
                <div class="mb-3 p-2.5 bg-error-container/60 text-on-error-container rounded-md border border-error/20 text-xs font-semibold">
                    {{ $dateError }}
                </div>
            @endif
            <form method="GET" action="{{ route('monitoring.flowmeter') }}" class="flex flex-col md:flex-row gap-3 items-end">
                <input type="hidden" name="period" value="custom">
                <div class="flex-1 w-full">
                    <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Start Date</label>
                    <input type="date" id="fm-start-date" name="start_date" value="{{ $startDateValue }}" required onchange="syncFlowmeterExportLinks()" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary outline-none">
                </div>
                <div class="flex-1 w-full">
                    <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">End Date</label>
                    <input type="date" id="fm-end-date" name="end_date" value="{{ $endDateValue }}" required onchange="syncFlowmeterExportLinks()" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary outline-none">
                </div>
                <div class="w-full md:w-52">
                    <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Report Format</label>
                    <select id="fm-report-format" name="report_format" onchange="syncFlowmeterExportLinks()" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary outline-none">
                        <option value="detail" {{ $reportFormat === 'detail' ? 'selected' : '' }}>Detail</option>
                        <option value="daily_summary" {{ $reportFormat === 'daily_summary' ? 'selected' : '' }}>Non-Detail (Daily Summary)</option>
                    </select>
                </div>
                <button type="submit" class="w-full md:w-auto px-5 py-2 bg-primary text-on-primary font-bold rounded-md hover:bg-primary/90 transition-colors h-[38px] flex items-center justify-center gap-2 text-xs">
                    <span class="material-symbols-outlined text-sm">filter_alt</span> Generate Report
                </button>
            </form>
        </div>

        <!-- READING HISTORY TABLE -->
        <div class="bg-surface-container-lowest rounded-lg shadow-sm overflow-hidden border border-surface-container-low">
            <div class="overflow-x-auto">
                @if($reportFormat === 'daily_summary')
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-outline-variant/30">
                                <th class="px-6 py-4">Date (WIB)</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Closing Totalizer (L)</th>
                                <th class="px-6 py-4 text-right">Daily Consumption (L)</th>
                                <th class="px-6 py-4">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container-low">
                            @forelse($dailySummary as $day)
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="px-6 py-3 font-mono text-xs text-on-surface">{{ $day['date_label'] }}</td>
                                    <td class="px-6 py-3">
                                        @if($day['status'] === 'OK')
                                            <span class="px-2 py-0.5 bg-secondary/10 text-secondary rounded text-[10px] font-black uppercase">OK</span>
                                        @elseif($day['status'] === 'RESET_OR_ROLLOVER_DETECTED')
                                            <span class="px-2 py-0.5 bg-error/10 text-error rounded text-[10px] font-black uppercase">RESET_OR_ROLLOVER_DETECTED</span>
                                        @else
                                            <span class="px-2 py-0.5 bg-surface-container-high text-outline rounded text-[10px] font-black uppercase">{{ $day['status'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-right font-mono text-xs {{ $day['closing_totalizer_liters'] !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                        {{ $day['closing_totalizer_liters'] !== null ? number_format($day['closing_totalizer_liters'], 2) : '—' }}
                                    </td>
                                    <td class="px-6 py-3 text-right font-mono text-xs {{ $day['daily_consumption_liters'] !== null ? 'text-primary font-bold' : 'text-outline italic' }}">
                                        {{ $day['daily_consumption_liters'] !== null ? number_format($day['daily_consumption_liters'], 2) : '—' }}
                                    </td>
                                    <td class="px-6 py-3 text-xs text-outline">{{ $day['keterangan'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-outline italic">
                                        Tidak ada data pada rentang tanggal ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-outline-variant/30">
                            <th class="px-6 py-4">Timestamp (WIB)</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Totalizer (L)</th>
                            <th class="px-6 py-4">Keterangan</th>
                            <th class="px-6 py-4 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-low">
                        @forelse($history as $row)
                            @php
                                $regs = is_array($row->raw_registers_totalizer) ? $row->raw_registers_totalizer : null;
                                $hexList = $regs ? array_map(fn($v) => sprintf('0x%04X', (int) $v), $regs) : null;
                            @endphp
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="px-6 py-3 font-mono text-xs text-on-surface">{{ $row->recorded_at->format('d M Y H:i:s') }}</td>
                                <td class="px-6 py-3">
                                    @if($row->communication_status === 'OK')
                                        <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-black uppercase">OK</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-[10px] font-black uppercase">{{ $row->communication_status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $row->decoded_totalizer_liters !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                    {{ $row->decoded_totalizer_liters !== null ? number_format($row->decoded_totalizer_liters, 2) : '—' }}
                                </td>
                                <td class="px-6 py-3 text-xs text-outline">—</td>
                                <td class="px-6 py-3 text-right">
                                    <button type="button"
                                        data-timestamp="{{ $row->recorded_at->format('d M Y H:i:s') }}"
                                        data-status="{{ $row->communication_status }}"
                                        data-dec="{{ $regs ? '[' . implode(', ', $regs) . ']' : 'NULL' }}"
                                        data-hex="{{ $hexList ? '[' . implode(', ', $hexList) . ']' : 'NULL' }}"
                                        data-dosing="{{ $row->dosing_count !== null ? $row->dosing_count : 'NULL' }}"
                                        data-error="{{ $row->error_message ?? '—' }}"
                                        onclick="openFlowmeterDetailModal(this)"
                                        class="px-3 py-1 bg-primary/10 text-primary hover:bg-primary hover:text-on-primary rounded text-xs font-bold transition-colors">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-outline italic">
                                    Belum ada data pembacaan flowmeter pada rentang waktu ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                @endif
            </div>
            @if($reportFormat === 'detail' && $history && $history->hasPages())
                <div class="px-6 py-4 border-t border-surface-container-low">
                    {{ $history->links() }}
                </div>
            @endif
        </div>
    </div>
</main>

<!-- Raw Data Detail Modal -->
<div id="flowmeterDetailModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-md rounded-xl shadow-2xl border border-surface-container-low overflow-hidden">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/40 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase tracking-wider">Raw Flowmeter Reading Detail</h3>
            <button type="button" onclick="closeFlowmeterDetailModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <div class="p-6 space-y-3 text-xs">
            <div class="flex justify-between border-b border-surface-container-low pb-2">
                <span class="text-outline font-bold uppercase">Timestamp (WIB)</span>
                <span id="fm-det-ts" class="font-mono font-bold text-on-surface"></span>
            </div>
            <div class="flex justify-between border-b border-surface-container-low pb-2">
                <span class="text-outline font-bold uppercase">Status</span>
                <span id="fm-det-status" class="font-mono font-bold text-on-surface"></span>
            </div>
            <div class="flex justify-between border-b border-surface-container-low pb-2">
                <span class="text-outline font-bold uppercase">Raw Decimal</span>
                <span id="fm-det-dec" class="font-mono font-bold text-on-surface"></span>
            </div>
            <div class="flex justify-between border-b border-surface-container-low pb-2">
                <span class="text-outline font-bold uppercase">Raw Hexadecimal</span>
                <span id="fm-det-hex" class="font-mono font-bold text-primary"></span>
            </div>
            <div class="flex justify-between border-b border-surface-container-low pb-2">
                <span class="text-outline font-bold uppercase">Dosing Count</span>
                <span id="fm-det-dosing" class="font-mono font-bold text-on-surface"></span>
            </div>
            <div>
                <span class="text-outline font-bold uppercase block mb-1">Error Message</span>
                <p id="fm-det-error" class="font-mono text-on-surface-variant bg-surface-container-low p-2.5 rounded break-words"></p>
            </div>
        </div>
        <div class="px-6 py-3 bg-surface-container-low/30 border-t border-surface-container-low flex justify-end">
            <button type="button" onclick="closeFlowmeterDetailModal()" class="px-4 py-2 bg-primary text-on-primary text-xs font-bold rounded-md hover:bg-primary/90">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function syncFlowmeterExportLinks() {
        const startEl = document.getElementById('fm-start-date');
        const endEl = document.getElementById('fm-end-date');
        const fmtEl = document.getElementById('fm-report-format');
        if (!startEl || !endEl || !fmtEl) return;

        ['fm-export-excel', 'fm-export-pdf'].forEach((id) => {
            const link = document.getElementById(id);
            if (!link) return;
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('period', 'custom');
            url.searchParams.set('start_date', startEl.value);
            url.searchParams.set('end_date', endEl.value);
            url.searchParams.set('report_format', fmtEl.value);
            link.href = url.toString();
        });
    }
    document.addEventListener('DOMContentLoaded', syncFlowmeterExportLinks);

    function openFlowmeterDetailModal(btn) {
        const d = btn.dataset;
        document.getElementById('fm-det-ts').textContent = d.timestamp;
        document.getElementById('fm-det-status').textContent = d.status;
        document.getElementById('fm-det-dec').textContent = d.dec;
        document.getElementById('fm-det-hex').textContent = d.hex;
        document.getElementById('fm-det-dosing').textContent = d.dosing;
        document.getElementById('fm-det-error').textContent = d.error;

        const modal = document.getElementById('flowmeterDetailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeFlowmeterDetailModal() {
        const modal = document.getElementById('flowmeterDetailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('flowmeterDetailModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeFlowmeterDetailModal();
    });
</script>
@endsection
