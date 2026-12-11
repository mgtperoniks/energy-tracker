@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-6 md:p-8 max-w-7xl mx-auto">

        <!-- HEADER -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">MFO Flowmeter Monitoring</h1>
                <p class="text-on-surface-variant text-sm mt-1">Monitoring data mentah register Modbus FC03 (Slave ID 1 — Gateway 10.88.8.17:502).</p>
            </div>
        </div>

        <!-- OVERVIEW CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Latest Communication Status</div>
                <div class="mt-2 flex items-center gap-2">
                    @if($latest && $latest->communication_status === 'OK')
                        <span class="px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container text-xs font-black uppercase">OK</span>
                    @elseif($latest)
                        <span class="px-2.5 py-1 rounded-full bg-error-container text-on-error-container text-xs font-black uppercase">{{ $latest->communication_status }}</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-surface-container-high text-outline text-xs font-black uppercase">NO DATA</span>
                    @endif
                </div>
                <div class="text-[11px] font-mono text-on-surface-variant mt-2">
                    Last: {{ $latest ? $latest->recorded_at->format('d M Y H:i:s') : '-' }}
                </div>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Latest Dosing Count</div>
                <div class="text-2xl font-black text-primary mono-value mt-1">
                    {{ $latest && $latest->dosing_count !== null ? number_format($latest->dosing_count) : 'NULL' }}
                </div>
                <div class="text-[11px] text-on-surface-variant mt-1">Register 40025 (Offset 24)</div>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Latest Raw Totalizer (40001–40004)</div>
                <div class="text-sm font-bold text-on-surface mono-value mt-2 break-all">
                    @if($latest && is_array($latest->raw_registers_totalizer))
                        [{{ implode(', ', $latest->raw_registers_totalizer) }}]
                    @else
                        <span class="text-outline italic">NULL</span>
                    @endif
                </div>
                <div class="text-[11px] text-on-surface-variant mt-1">Undecoded Raw Registers</div>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Reading Summary</div>
                <div class="flex items-baseline gap-4 mt-1">
                    <div>
                        <span class="text-2xl font-black text-secondary mono-value">{{ number_format($successCount) }}</span>
                        <span class="text-[10px] font-bold text-outline uppercase ml-1">OK</span>
                    </div>
                    <div>
                        <span class="text-2xl font-black text-error mono-value">{{ number_format($failedCount) }}</span>
                        <span class="text-[10px] font-bold text-outline uppercase ml-1">Failed</span>
                    </div>
                </div>
                <div class="text-[11px] text-on-surface-variant mt-1">Total: {{ number_format($successCount + $failedCount) }} records</div>
            </div>
        </div>

        @if($latestError)
            <div class="mb-6 p-4 bg-error-container/60 text-on-error-container rounded-lg border border-error/20 flex items-start gap-3 shadow-sm">
                <span class="material-symbols-outlined text-xl text-error mt-0.5">warning</span>
                <div class="text-xs">
                    <div class="font-black uppercase tracking-wider">Latest Communication Error ({{ $latestError->recorded_at->format('d M Y H:i:s') }})</div>
                    <p class="mt-0.5 font-mono">{{ $latestError->communication_status }}: {{ $latestError->error_message ?: 'No error details.' }}</p>
                </div>
            </div>
        @endif

        <!-- FILTER BAR -->
        <div class="bg-surface-container-lowest p-6 rounded-lg shadow-sm border border-surface-container-low mb-6">
            <form method="GET" action="{{ route('monitoring.flowmeter') }}" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="w-full md:w-56">
                    <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Period</label>
                    <select name="period" id="fm-period" onchange="toggleCustomDates()" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="last_7_days" {{ $period === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="last_30_days" {{ $period === 'last_30_days' ? 'selected' : '' }}>Last 30 Days</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <div id="fm-custom-dates" class="flex-1 w-full {{ $period === 'custom' ? 'flex' : 'hidden' }} items-center gap-2">
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">From</label>
                        <input type="date" name="from" value="{{ $from }}" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary outline-none">
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">To</label>
                        <input type="date" name="to" value="{{ $to }}" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary outline-none">
                    </div>
                </div>

                <button type="submit" class="w-full md:w-auto px-6 py-2 bg-primary text-on-primary font-bold rounded-md hover:bg-primary/90 transition-colors h-[38px] flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-sm">filter_alt</span> Apply Filter
                </button>
            </form>
        </div>

        <!-- READING HISTORY TABLE -->
        <div class="bg-surface-container-lowest rounded-lg shadow-sm overflow-hidden border border-surface-container-low">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-outline-variant/30">
                            <th class="px-6 py-4">Timestamp (WIB)</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Register 40001</th>
                            <th class="px-6 py-4 text-right">Register 40002</th>
                            <th class="px-6 py-4 text-right">Register 40003</th>
                            <th class="px-6 py-4 text-right">Register 40004</th>
                            <th class="px-6 py-4 text-right">Dosing Count</th>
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
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $regs !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                    {{ $regs !== null && isset($regs[0]) ? $regs[0] : 'NULL' }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $regs !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                    {{ $regs !== null && isset($regs[1]) ? $regs[1] : 'NULL' }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $regs !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                    {{ $regs !== null && isset($regs[2]) ? $regs[2] : 'NULL' }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $regs !== null ? 'text-on-surface font-bold' : 'text-outline italic' }}">
                                    {{ $regs !== null && isset($regs[3]) ? $regs[3] : 'NULL' }}
                                </td>
                                <td class="px-6 py-3 text-right font-mono text-xs {{ $row->dosing_count !== null ? 'text-primary font-bold' : 'text-outline italic' }}">
                                    {{ $row->dosing_count !== null ? $row->dosing_count : 'NULL' }}
                                </td>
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
                                <td colspan="8" class="px-6 py-12 text-center text-outline italic">
                                    Belum ada data pembacaan flowmeter pada rentang waktu ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($history->hasPages())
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
    function toggleCustomDates() {
        const period = document.getElementById('fm-period').value;
        const box = document.getElementById('fm-custom-dates');
        if (period === 'custom') {
            box.classList.remove('hidden');
            box.classList.add('flex');
        } else {
            box.classList.add('hidden');
            box.classList.remove('flex');
        }
    }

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
