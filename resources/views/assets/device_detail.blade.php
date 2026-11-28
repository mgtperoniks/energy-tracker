@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-6 md:p-8 max-w-7xl mx-auto space-y-8">

        <!-- Breadcrumb & Back -->
        <div class="flex items-center justify-between">
            <nav class="flex items-center gap-2 text-xs text-outline font-bold">
                <a href="{{ route('assets.devices') }}" class="hover:text-primary transition-colors flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Device Registry
                </a>
                <span>/</span>
                <span class="text-on-surface">{{ $device->name }}</span>
            </nav>

            <div class="flex items-center gap-3">
                <button onclick="openEditModal()" class="px-4 py-2 bg-primary text-white text-xs font-bold rounded-lg shadow-sm hover:bg-primary/90 flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm">tune</span>
                    Konfigurasi Perangkat
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-secondary-container/30 border-l-4 border-secondary text-on-secondary-container px-4 py-3 rounded-lg text-sm font-bold flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary">check_circle</span>
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-error-container/40 border-l-4 border-error text-on-error-container px-4 py-3 rounded-lg text-sm font-bold space-y-1">
                @foreach($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-error text-sm">warning</span>
                        {{ $error }}
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Header Card -->
        <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-3xl">electric_meter</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-black text-on-surface tracking-tight">{{ $device->name }}</h1>
                        
                        @if($device->is_online)
                            <span class="px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-bold text-[10px] uppercase tracking-wide flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                                Telemetri Online
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-surface-container-high text-outline font-bold text-[10px] uppercase tracking-wide flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                Telemetri Offline
                            </span>
                        @endif

                        @if($device->verification_status === 'VERIFIED')
                            <span class="px-2.5 py-1 rounded-full bg-sky-100 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 font-bold text-[10px] uppercase tracking-wide flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">verified</span> Config Verified
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 font-bold text-[10px] uppercase tracking-wide flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">pending</span> Not Verified
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-outline mt-1 font-mono">
                        Slave ID: <strong class="text-primary font-bold text-sm">{{ $device->slave_id }}</strong> • 
                        Tipe: {{ strtoupper(str_replace('_', ' ', $device->type)) }} • 
                        Protokol: {{ $device->communication_type }}
                    </p>
                </div>
            </div>

            <!-- Quick Telemetry Glance -->
            @php
                $latestRaw = $device->powerReadingsRaw->first();
            @endphp
            <div class="flex items-center gap-4 bg-surface/50 p-3 rounded-xl border border-surface-container-low text-xs">
                <div>
                    <span class="text-[10px] font-bold text-outline uppercase block">Active Power</span>
                    <span class="font-mono font-black text-sm text-on-surface">{{ $latestRaw ? number_format($latestRaw->power_kw, 2) . ' kW' : '-' }}</span>
                </div>
                <div class="h-8 w-px bg-outline-variant/40"></div>
                <div>
                    <span class="text-[10px] font-bold text-outline uppercase block">Total Energy</span>
                    <span class="font-mono font-black text-sm text-primary">{{ $latestRaw ? number_format($latestRaw->kwh_total, 1) . ' kWh' : '-' }}</span>
                </div>
                <div class="h-8 w-px bg-outline-variant/40"></div>
                <div>
                    <span class="text-[10px] font-bold text-outline uppercase block">Last Seen</span>
                    <span class="font-mono font-bold text-outline text-[11px]">{{ $device->last_seen_at ? $device->last_seen_at->format('H:i:s') : 'Never' }}</span>
                </div>
            </div>
        </div>

        <!-- Technical Specification Dashboard (Grid) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Card 1: Communication Configuration & Gateway/Bus -->
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-6">
                <div class="flex items-center justify-between border-b border-surface-container-low pb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-base">settings_ethernet</span>
                        Communication Configuration & Physical Path
                    </h3>
                </div>

                <!-- High-Impact Quick Box for Field Technicians -->
                <div class="p-4 bg-primary/5 rounded-xl border border-primary/15 space-y-3">
                    <div class="text-[11px] font-black uppercase tracking-wider text-primary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm">cable</span>
                        Rute Komunikasi Serial ke Ethernet (Teknisi SOP)
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div>
                            <span class="text-[9px] text-outline font-bold uppercase block">Gateway</span>
                            <span class="font-bold text-on-surface block">{{ $device->rs485Bus?->gateway?->name ?: 'Unassigned' }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] text-outline font-bold uppercase block">Gateway IP</span>
                            <span class="font-mono font-bold text-on-surface block">{{ $device->rs485Bus?->gateway?->ip_address ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] text-outline font-bold uppercase block">TCP Port</span>
                            <span class="font-mono font-bold text-on-surface block">{{ $device->rs485Bus?->gateway?->tcp_port ?: '502' }}</span>
                        </div>
                        <div>
                            <span class="text-[9px] text-outline font-bold uppercase block">Modbus Slave ID</span>
                            <span class="font-mono font-black text-primary text-sm block">{{ $device->slave_id }}</span>
                        </div>
                    </div>
                </div>

                <!-- Detailed Parameters Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">RS485 Bus Name</span>
                        <span class="font-bold text-on-surface mt-0.5 block">{{ $device->rs485Bus?->bus_name ?: 'None' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Physical Port</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">{{ $device->rs485Bus?->physical_port ?: 'Port 1' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Baud Rate</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">
                            {{ $device->rs485Bus?->baudrate ?: '9600 (SOP Std)' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Parity</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">{{ $device->rs485Bus?->parity ?: 'None (SOP Std)' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Data & Stop Bits</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">
                            {{ $device->rs485Bus?->data_bits ?: 8 }}-{{ $device->rs485Bus?->stop_bits ?: 1 }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Polling Interval</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">{{ $device->polling_interval ?: 60 }} detik</span>
                    </div>
                </div>

                <!-- Gateway Network Extra -->
                <div class="pt-3 border-t border-surface-container-low text-xs space-y-2">
                    <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Spesifikasi Gateway Ethernet</span>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-outline">
                        <div>MAC: <strong class="text-on-surface font-mono">{{ $device->rs485Bus?->gateway?->mac_address ?: 'UNKNOWN' }}</strong></div>
                        <div>Work Mode: <strong class="text-on-surface font-mono">{{ $device->rs485Bus?->gateway?->work_mode ?: 'TCP Server' }}</strong></div>
                        <div>RFC2217: <strong class="text-on-surface font-mono">OFF (Passed)</strong></div>
                    </div>
                </div>

                <!-- API Ingestion Auth Token -->
                <div class="pt-3 border-t border-surface-container-low">
                    <span class="text-[10px] font-bold text-outline uppercase tracking-wider block mb-1">API Token Ingestion Telemetri</span>
                    <div class="flex items-center gap-2">
                        <code class="bg-surface-container-high px-3 py-1.5 rounded-lg text-outline font-mono text-xs flex-1 truncate">
                            {{ Str::limit($device->api_token, 30, '••••••••••••••••') }}
                        </code>
                        <button onclick="navigator.clipboard.writeText('{{ $device->api_token }}'); alert('Token telemetri berhasil disalin!')" class="p-2 hover:bg-primary/10 text-primary rounded-lg transition-all" title="Salin Token">
                            <span class="material-symbols-outlined text-base">content_copy</span>
                        </button>
                    </div>
                    <p class="text-[10px] text-outline/60 mt-1">Digunakan oleh script Python daemon melalui header <code>X-Device-Token</code>.</p>
                </div>
            </div>

            <!-- Card 2: General & Machine Information -->
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-6">
                <div class="flex items-center justify-between border-b border-surface-container-low pb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-base">precision_manufacturing</span>
                        General, Machine & Physical Location
                    </h3>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Nama Unit</span>
                        <span class="font-bold text-on-surface mt-0.5 block">{{ $device->name }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Tipe Sensor/Meter</span>
                        <span class="font-bold text-on-surface mt-0.5 block">{{ ucwords(str_replace('_', ' ', $device->type)) }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Pabrikan / Model</span>
                        <span class="font-bold text-on-surface mt-0.5 block">{{ $device->manufacturer ?: 'Schneider Electric' }} ({{ $device->model ?: 'PM2220' }})</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Nomor Seri Fisik</span>
                        <span class="font-mono font-bold text-on-surface mt-0.5 block">{{ $device->serial_number ?: 'Not Recorded' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Mesin Terkait</span>
                        <span class="font-bold text-primary mt-0.5 block">
                            {{ $device->machine ? $device->machine->code . ' - ' . $device->machine->name : 'Unlinked' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Lokasi Pabrik</span>
                        <span class="font-bold text-on-surface mt-0.5 block">
                            {{ $device->machine?->location?->name ?: 'PT Peroni Karya Sentra' }}
                        </span>
                    </div>
                </div>

                <!-- Verification Info -->
                <div class="p-4 bg-surface rounded-xl border border-surface-container-low space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-outline uppercase text-[10px]">Audit Verifikasi Fisik</span>
                        @if($device->verification_status === 'VERIFIED')
                            <span class="text-secondary font-bold text-[11px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">check_circle</span> TERVERIFIKASI
                            </span>
                        @else
                            <span class="text-amber-600 font-bold text-[11px] flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">pending</span> BELUM TERVERIFIKASI
                            </span>
                        @endif
                    </div>
                    <div class="text-outline text-[11px] flex items-center gap-4">
                        <span>Waktu Verifikasi: <strong class="text-on-surface">{{ $device->last_verified_at ? $device->last_verified_at->format('Y-m-d H:i') : '-' }}</strong></span>
                        <span>Oleh: <strong class="text-on-surface">{{ $device->verifier?->name ?: '-' }}</strong></span>
                    </div>
                </div>

                @if($device->notes)
                <div class="p-3 bg-surface-container-high/40 rounded-xl text-xs text-outline">
                    <strong class="text-on-surface block mb-0.5">Catatan Teknis:</strong>
                    {{ $device->notes }}
                </div>
                @endif
            </div>

        </div>

        <!-- Telemetry Live Stream Table -->
        <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-surface-container-low pb-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-on-surface flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-base">monitoring</span>
                    Riwayat Telemetri Terakhir (15 Sampel Masuk)
                </h3>
                <span class="text-[10px] text-outline font-mono">Tabel: power_readings_raw</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-surface-container-low">
                            <th class="px-4 py-3">Waktu (WIB)</th>
                            <th class="px-4 py-3">Active Power (kW)</th>
                            <th class="px-4 py-3">Energy (kWh)</th>
                            <th class="px-4 py-3">Tegangan (V)</th>
                            <th class="px-4 py-3">Arus (A)</th>
                            <th class="px-4 py-3">Power Factor</th>
                            <th class="px-4 py-3 text-center">Quality</th>
                            <th class="px-4 py-3 text-center">Gap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-low font-mono">
                        @forelse($device->powerReadingsRaw as $reading)
                        <tr class="hover:bg-surface-container-low/40">
                            <td class="px-4 py-2.5 font-bold text-on-surface">{{ $reading->recorded_at->format('Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-2.5 text-primary font-bold">{{ number_format($reading->power_kw, 2) }}</td>
                            <td class="px-4 py-2.5 font-bold">{{ number_format($reading->kwh_total, 2) }}</td>
                            <td class="px-4 py-2.5 text-outline">{{ $reading->voltage ? number_format($reading->voltage, 1) : '-' }}</td>
                            <td class="px-4 py-2.5 text-outline">{{ $reading->current ? number_format($reading->current, 1) : '-' }}</td>
                            <td class="px-4 py-2.5 text-outline">{{ $reading->power_factor ? number_format($reading->power_factor, 2) : '-' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded text-[9px] font-bold @if($reading->telemetry_quality === 'GOOD') bg-secondary-container text-on-secondary-container @else bg-amber-100 text-amber-800 @endif">
                                    {{ $reading->telemetry_quality ?: 'GOOD' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if($reading->gap_detected)
                                    <span class="material-symbols-outlined text-amber-500 text-sm" title="Data Gap Detected">warning</span>
                                @else
                                    <span class="text-outline/40 text-[10px]">OK</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-outline italic">
                                Belum ada telemetri raw yang tercatat untuk perangkat ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Technical Documents & Configuration History (Audit Trail) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Section 6: Technical Documents -->
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-6">
                <div class="flex items-center justify-between border-b border-surface-container-low pb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-base">folder_open</span>
                        Dokumen Teknis & Register Map ({{ $device->documents->count() }})
                    </h3>
                    <button onclick="openUploadDocModal()" class="px-3 py-1.5 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary/90 flex items-center gap-1 transition-all">
                        <span class="material-symbols-outlined text-sm">upload_file</span>
                        Unggah Dokumen
                    </button>
                </div>

                <div class="space-y-3">
                    @forelse($device->documents as $doc)
                    <div class="p-3.5 rounded-xl border border-surface-container-low bg-surface flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">description</span>
                            </span>
                            <div>
                                <h4 class="font-bold text-on-surface">{{ $doc->title }}</h4>
                                <div class="text-[11px] text-outline flex items-center gap-2 mt-0.5">
                                    <span class="px-1.5 py-0.5 bg-surface-container-high rounded text-[9px] font-bold">{{ $doc->document_type_label }}</span>
                                    <span>•</span>
                                    <span>{{ $doc->formatted_file_size }}</span>
                                    <span>•</span>
                                    <span>{{ $doc->created_at->format('d M Y') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            <a href="{{ route('assets.documents.download', $doc->id) }}" class="p-1.5 text-primary hover:bg-primary/10 rounded-lg transition-all" title="Unduh Berkas">
                                <span class="material-symbols-outlined text-base">download</span>
                            </a>
                            <form method="POST" action="{{ route('assets.documents.delete', $doc->id) }}" onsubmit="return confirm('Hapus dokumen ini?')" class="m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-error hover:bg-error/10 rounded-lg transition-all" title="Hapus Dokumen">
                                    <span class="material-symbols-outlined text-base">delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    @empty
                    <div class="p-8 text-center border-2 border-dashed border-outline-variant/30 rounded-xl space-y-2">
                        <span class="material-symbols-outlined text-3xl text-outline/40">description</span>
                        <p class="text-xs text-outline italic">Belum ada manual, datasheet, atau register map yang diunggah.</p>
                        <button onclick="openUploadDocModal()" class="text-xs font-bold text-primary hover:underline">
                            + Unggah Dokumen Teknis Sekarang
                        </button>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Section 7: Configuration History (Audit Trail) -->
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-6">
                <div class="flex items-center justify-between border-b border-surface-container-low pb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-base">history</span>
                        Configuration Audit Trail ({{ $device->configAudits->count() }})
                    </h3>
                </div>

                <div class="space-y-3 max-h-[360px] overflow-y-auto custom-scrollbar pr-1">
                    @forelse($device->configAudits as $audit)
                    <div class="p-3.5 rounded-xl border border-surface-container-low bg-surface space-y-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-primary">{{ $audit->action }}</span>
                            <span class="text-[10px] text-outline font-mono">{{ $audit->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="text-[11px] text-on-surface">
                            Oleh: <strong>{{ $audit->user?->name ?: 'System' }}</strong>
                        </div>
                        @if($audit->notes)
                            <div class="text-[11px] text-outline italic">{{ $audit->notes }}</div>
                        @endif
                    </div>
                    @empty
                    <div class="p-8 text-center border-2 border-dashed border-outline-variant/30 rounded-xl">
                        <p class="text-xs text-outline italic">Belum ada catatan perubahan konfigurasi untuk perangkat ini.</p>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>
</main>

<!-- Modal: Quick Edit Configuration -->
<div id="editConfigModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">tune</span>
                Ubah Konfigurasi Perangkat
            </h3>
            <button onclick="closeEditModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.devices.update') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="device_id" value="{{ $device->id }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Perangkat</label>
                    <input type="text" name="name" value="{{ $device->name }}" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Mesin Terkait</label>
                    <select name="machine_id" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                        <option value="">-- Tidak Terhubung ke Mesin --</option>
                        @foreach($machines as $m)
                            <option value="{{ $m->id }}" @selected($device->machine_id == $m->id)>{{ $m->code }} - {{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">RS485 Bus & Gateway</label>
                    <select name="rs485_bus_id" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="">-- Unassigned (Tanpa Bus) --</option>
                        @foreach($allBuses as $b)
                            <option value="{{ $b->id }}" @selected($device->rs485_bus_id == $b->id)>{{ $b->bus_name }} ({{ $b->gateway?->ip_address }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Modbus Slave ID</label>
                    <input type="number" name="slave_id" value="{{ $device->slave_id }}" required min="1" max="247" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono font-bold text-primary outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Polling Interval (Detik)</label>
                    <input type="number" name="polling_interval" value="{{ $device->polling_interval ?: 60 }}" min="5" max="3600" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Manufaktur</label>
                    <input type="text" name="manufacturer" value="{{ $device->manufacturer }}" placeholder="Schneider Electric" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Model Unit</label>
                    <input type="text" name="model" value="{{ $device->model }}" placeholder="PM2220" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nomor Seri Fisik (Serial No)</label>
                    <input type="text" name="serial_number" value="{{ $device->serial_number }}" placeholder="SN1234..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi</label>
                    <select name="verification_status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED" @selected($device->verification_status === 'NOT_VERIFIED')>NOT_VERIFIED</option>
                        <option value="VERIFIED" @selected($device->verification_status === 'VERIFIED')>VERIFIED</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Alasan / Catatan Perubahan (Audit Trail)</label>
                    <input type="text" name="audit_reason" placeholder="Keterangan perubahan parameter teknis..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Upload Technical Document -->
<div id="uploadDocModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-lg rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">upload_file</span>
                Unggah Dokumen Teknis
            </h3>
            <button onclick="closeUploadDocModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.devices.documents.upload', $device->id) }}" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-outline uppercase tracking-wider mb-1">Judul Dokumen</label>
                <input type="text" name="title" required placeholder="Contoh: PM2220 Modbus Register Map Rev 2" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
            </div>

            <div>
                <label class="block font-bold text-outline uppercase tracking-wider mb-1">Jenis Dokumen</label>
                <select name="document_type" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                    <option value="register_map">Modbus Register Map</option>
                    <option value="commissioning_sop">SOP Commissioning</option>
                    <option value="datasheet">Datasheet Produk</option>
                    <option value="user_manual">User Manual</option>
                    <option value="wiring_diagram">Wiring Diagram (Pengkabelan)</option>
                    <option value="commissioning_report">Laporan Commissioning</option>
                </select>
            </div>

            <div>
                <label class="block font-bold text-outline uppercase tracking-wider mb-1">Pilih Berkas Dokumen</label>
                <input type="file" name="document" required class="w-full bg-surface border border-outline-variant rounded-lg p-2 text-on-surface file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                <p class="text-[10px] text-outline mt-1">Format: PDF, Word, Excel, Gambar (Max 15MB).</p>
            </div>

            <div>
                <label class="block font-bold text-outline uppercase tracking-wider mb-1">Catatan Tambahan</label>
                <textarea name="notes" rows="2" placeholder="Catatan versi revisi..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeUploadDocModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Unggah Berkas</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal() {
        document.getElementById('editConfigModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editConfigModal').classList.add('hidden');
    }

    function openUploadDocModal() {
        document.getElementById('uploadDocModal').classList.remove('hidden');
    }
    function closeUploadDocModal() {
        document.getElementById('uploadDocModal').classList.add('hidden');
    }
</script>
@endsection
