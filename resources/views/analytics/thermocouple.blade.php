@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-6 md:p-8 max-w-7xl mx-auto">

        <!-- HEADER WITH DOWNLOAD BUTTONS -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Thermocouple Measurement Report</h1>
                <p class="text-on-surface-variant text-sm mt-1">Riwayat hasil pengukuran temperatur thermocouple (rentang valid 1500–1800 °C).</p>
            </div>
            <div class="flex items-center gap-2">
                @if($reports->isNotEmpty())
                    <a href="{{ route('analytics.thermocouple.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="px-4 py-2 bg-secondary text-on-secondary font-medium rounded-md hover:bg-secondary/90 transition-colors flex items-center gap-2 text-sm shadow-sm">
                        <span class="material-symbols-outlined text-sm">download</span> Excel
                    </a>
                    <a href="{{ route('analytics.thermocouple.pdf', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="px-4 py-2 bg-error text-on-error font-medium rounded-md hover:bg-error/90 transition-colors flex items-center gap-2 text-sm shadow-sm">
                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span> PDF
                    </a>
                @else
                    <button type="button" disabled class="px-4 py-2 bg-surface-container-high text-outline font-medium rounded-md cursor-not-allowed flex items-center gap-2 text-sm opacity-50" title="Excel dan PDF export tersedia jika ada data pada rentang tanggal">
                        <span class="material-symbols-outlined text-sm">download</span> Excel
                    </button>
                    <button type="button" disabled class="px-4 py-2 bg-surface-container-high text-outline font-medium rounded-md cursor-not-allowed flex items-center gap-2 text-sm opacity-50" title="Excel dan PDF export tersedia jika ada data pada rentang tanggal">
                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span> PDF
                    </button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-secondary-container text-on-secondary-container rounded-lg border border-secondary/20 flex items-center gap-3 shadow-sm">
                <span class="material-symbols-outlined text-xl text-secondary">check_circle</span>
                <p class="text-xs font-bold">{{ session('success') }}</p>
            </div>
        @endif

        @if($errors->has('date_range'))
            <div class="mb-6 p-4 bg-error-container text-on-error-container rounded-lg border border-error/20 flex items-center gap-4 shadow-sm">
                <span class="material-symbols-outlined text-2xl text-error">error</span>
                <div>
                    <h3 class="font-black text-xs uppercase tracking-widest">Validation Error</h3>
                    <p class="text-[11px] font-medium opacity-90">{{ $errors->first('date_range') }}</p>
                </div>
            </div>
        @endif

        <!-- DATE FILTER AREA -->
        <div class="bg-surface-container-lowest p-6 rounded-lg shadow-sm border border-surface-container-low mb-6">
            <form method="GET" action="{{ route('analytics.thermocouple') }}" id="thermocouple-filter-form" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Date Range (Max 45 Days)</label>
                    <div class="flex items-center gap-2">
                        <input type="date" name="start_date" value="{{ $startDate }}" required class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all">
                        <span class="text-outline-variant font-bold">to</span>
                        <input type="date" name="end_date" value="{{ $endDate }}" required class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all">
                    </div>
                </div>
                <button type="submit" class="w-full md:w-auto px-6 py-2 bg-primary text-on-primary font-bold rounded-md hover:bg-primary/90 transition-colors h-[38px] flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-sm">filter_alt</span> Apply Filter
                </button>
            </form>
        </div>

        <!-- SUMMARY CARDS -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Total Readings</div>
                <div class="text-2xl font-black text-on-surface mono-value mt-1">{{ number_format($summary['count']) }}</div>
            </div>
            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Min Temperature</div>
                <div class="text-2xl font-black text-primary mono-value mt-1">
                    {{ $summary['min'] !== null ? $summary['min'] : '-' }}
                    @if($summary['min'] !== null)<span class="text-sm font-bold">°C</span>@endif
                </div>
            </div>
            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Max Temperature</div>
                <div class="text-2xl font-black text-error mono-value mt-1">
                    {{ $summary['max'] !== null ? $summary['max'] : '-' }}
                    @if($summary['max'] !== null)<span class="text-sm font-bold">°C</span>@endif
                </div>
            </div>
            <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Avg Temperature</div>
                <div class="text-2xl font-black text-on-surface mono-value mt-1">
                    {{ $summary['avg'] !== null ? number_format($summary['avg'], 1) : '-' }}
                    @if($summary['avg'] !== null)<span class="text-sm font-bold">°C</span>@endif
                </div>
            </div>
        </div>

        <!-- TEMPERATURE CHART -->
        @if($chartPoints->isNotEmpty())
            <div class="bg-surface-container-lowest p-6 rounded-lg shadow-sm border border-surface-container-low mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-on-surface">Temperature Trend (1500–1800 °C)</h2>
                        <p class="text-xs text-on-surface-variant">Grafik waktu pengukuran terhadap suhu valid yang tersimpan.</p>
                    </div>
                </div>
                <div class="w-full h-64 relative">
                    <canvas id="thermocoupleChart"></canvas>
                </div>
            </div>
        @endif

        <!-- MEASUREMENTS TABLE -->
        <div class="bg-surface-container-lowest rounded-lg shadow-sm overflow-hidden border border-surface-container-low">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-outline-variant/30">
                            <th class="px-6 py-4 w-20">No</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Time</th>
                            <th class="px-6 py-4 text-right">Temperature (°C)</th>
                            <th class="px-6 py-4 text-right">Gun Info</th>
                            <th class="px-6 py-4">No Tuang</th>
                            <th class="px-6 py-4">No Dapur</th>
                            <th class="px-6 py-4">Shift</th>
                            <th class="px-6 py-4">Keterangan</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-low">
                        @forelse($reports as $row)
                            <tr class="hover:bg-surface-container-low/50 transition-colors">
                                <td class="px-6 py-3 font-mono text-xs text-outline">{{ $reports->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-3 font-mono text-xs font-medium text-on-surface">{{ $row->measured_at->format('d M Y') }}</td>
                                <td class="px-6 py-3 font-mono text-xs text-on-surface">{{ $row->measured_at->format('H:i:s') }}</td>
                                <td class="px-6 py-3 text-right font-mono font-bold text-on-surface">{{ $row->temperature_raw }}</td>
                                <td class="px-6 py-3 text-right font-mono text-xs text-on-surface-variant">
                                    {{ $row->gun_number !== null ? 'Gun #' . $row->gun_number : '-' }}
                                </td>
                                <td class="px-6 py-3 text-xs font-medium text-on-surface">
                                    {{ $row->pour_number !== null ? 'Tuang ' . $row->pour_number : '—' }}
                                </td>
                                <td class="px-6 py-3 text-xs font-medium text-on-surface">
                                    {{ $row->furnace_number !== null ? 'Dapur ' . $row->furnace_number : '—' }}
                                </td>
                                <td class="px-6 py-3 text-xs font-medium text-on-surface">
                                    {{ $row->shift_number !== null ? 'Shift ' . $row->shift_number : '—' }}
                                </td>
                                <td class="px-6 py-3 text-xs text-on-surface-variant max-w-xs break-words">
                                    {{ $row->description ?: '—' }}
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-time="{{ $row->measured_at->format('d M Y H:i:s') }}"
                                        data-temp="{{ $row->temperature_raw }}"
                                        data-pour-number="{{ $row->pour_number ?? '' }}"
                                        data-furnace-number="{{ $row->furnace_number ?? '' }}"
                                        data-shift-number="{{ $row->shift_number ?? '' }}"
                                        data-description="{{ $row->description ?? '' }}"
                                        onclick="openThermocoupleEditModal(this)"
                                        class="px-3 py-1 bg-primary/10 text-primary hover:bg-primary hover:text-on-primary rounded text-xs font-bold transition-colors">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-outline italic">
                                    Belum ada data pengukuran thermocouple pada rentang tanggal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reports->hasPages())
                <div class="px-6 py-4 border-t border-surface-container-low">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>
    </div>
</main>

<!-- Edit Pouring Metadata Modal -->
<div id="thermocoupleEditModal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-md rounded-xl shadow-2xl border border-surface-container-low overflow-hidden">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/40 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase tracking-wider">Edit Informasi Penuangan</h3>
            <button type="button" onclick="closeThermocoupleEditModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="thermocouple-edit-form" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PATCH')

            <div class="p-3 bg-surface-container-low rounded-lg text-xs flex justify-between items-center">
                <div>
                    <span class="text-outline block text-[10px] uppercase font-bold">Waktu Pengukuran</span>
                    <span id="tc-edit-time" class="font-mono font-bold text-on-surface"></span>
                </div>
                <div class="text-right">
                    <span class="text-outline block text-[10px] uppercase font-bold">Suhu</span>
                    <span id="tc-edit-temp" class="font-mono font-bold text-primary"></span>
                </div>
            </div>

            <div>
                <label for="tc-edit-pour" class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">No Tuang</label>
                <select id="tc-edit-pour" name="pour_number" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2.5 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    <option value="">— Kosongkan —</option>
                    @for($i = 1; $i <= 30; $i++)
                        <option value="{{ $i }}">Tuang {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="tc-edit-furnace" class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">No Dapur</label>
                <select id="tc-edit-furnace" name="furnace_number" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2.5 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    <option value="">— Kosongkan —</option>
                    @for($i = 1; $i <= 6; $i++)
                        <option value="{{ $i }}">Dapur {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="tc-edit-shift" class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Shift</label>
                <select id="tc-edit-shift" name="shift_number" class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2.5 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                    <option value="">— Kosongkan —</option>
                    @for($i = 1; $i <= 3; $i++)
                        <option value="{{ $i }}">Shift {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="tc-edit-description" class="block text-[10px] font-bold text-outline uppercase tracking-wider mb-1">Keterangan</label>
                <textarea id="tc-edit-description" name="description" rows="3" maxlength="2000" placeholder="Catatan tambahan (opsional)..." class="w-full bg-surface border border-outline-variant rounded-md text-sm p-2.5 text-on-surface focus:border-primary focus:ring-1 focus:ring-primary outline-none"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-between gap-2 border-t border-surface-container-low">
                <button type="button" onclick="clearThermocoupleEditFields()" class="px-3 py-2 text-xs font-bold text-error hover:bg-error/10 rounded-md transition-colors">
                    Kosongkan Semua
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeThermocoupleEditModal()" class="px-4 py-2 text-xs font-bold text-outline hover:bg-surface-container-high rounded-md transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-primary text-on-primary text-xs font-bold rounded-md hover:bg-primary/90 transition-colors">
                        Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@if($chartPoints->isNotEmpty())
<script src="{{ asset('assets/js/chart.js') }}"></script>
@endif
<script>
    const tcUpdateUrlTemplate = @json(route('analytics.thermocouple.update', ['measurement' => '__ID__']));

    function openThermocoupleEditModal(btn) {
        const data = btn.dataset;
        const modal = document.getElementById('thermocoupleEditModal');
        const form = document.getElementById('thermocouple-edit-form');
        form.action = tcUpdateUrlTemplate.replace('__ID__', data.id);

        document.getElementById('tc-edit-time').textContent = data.time;
        document.getElementById('tc-edit-temp').textContent = data.temp + ' °C';
        document.getElementById('tc-edit-pour').value = data.pourNumber || '';
        document.getElementById('tc-edit-furnace').value = data.furnaceNumber || '';
        document.getElementById('tc-edit-shift').value = data.shiftNumber || '';
        document.getElementById('tc-edit-description').value = data.description || '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeThermocoupleEditModal() {
        const modal = document.getElementById('thermocoupleEditModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function clearThermocoupleEditFields() {
        document.getElementById('tc-edit-pour').value = '';
        document.getElementById('tc-edit-furnace').value = '';
        document.getElementById('tc-edit-shift').value = '';
        document.getElementById('tc-edit-description').value = '';
    }

    document.getElementById('thermocoupleEditModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeThermocoupleEditModal();
    });
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('thermocouple-filter-form');
        if (form) {
            form.addEventListener('submit', function (e) {
                const s = form.querySelector('input[name="start_date"]').value;
                const t = form.querySelector('input[name="end_date"]').value;
                if (s && t) {
                    const start = new Date(s), end = new Date(t);
                    if (start > end) {
                        e.preventDefault();
                        alert('Tanggal mulai tidak boleh melebihi tanggal akhir.');
                        return;
                    }
                    if (Math.ceil(Math.abs(end - start) / 86400000) > 45) {
                        e.preventDefault();
                        alert('Maksimal rentang laporan adalah 45 hari.');
                    }
                }
            });
        }

        const canvas = document.getElementById('thermocoupleChart');
        if (canvas && typeof Chart !== 'undefined') {
            const points = @json($chartPoints);
            new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: points.map(p => p.time),
                    datasets: [{
                        label: 'Temperature (°C)',
                        data: points.map(p => p.temp),
                        borderColor: '#00628c',
                        backgroundColor: 'rgba(0, 98, 140, 0.1)',
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        fill: true,
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const p = points[ctx.dataIndex];
                                    const gunSuffix = p && p.gun !== null ? ` (Gun #${p.gun})` : '';
                                    return ` ${ctx.parsed.y} °C${gunSuffix}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            suggestedMin: 1500,
                            suggestedMax: 1800,
                            ticks: { font: { size: 10, weight: 'bold' } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10 }, maxTicksLimit: 10 }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection
