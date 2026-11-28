@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-6 md:p-8 max-w-7xl mx-auto space-y-8">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-2xl">devices</span>
                    <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Device Communication Registry</h1>
                </div>
                <p class="text-on-surface-variant text-sm mt-1">
                    Inventarisasi perangkat industri, alokasi Slave ID Modbus RS485, pemetaan gateway, dan status verifikasi fisik.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('assets.devices.pdf', request()->query()) }}" target="_blank" class="px-4 py-2 bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-xs font-bold rounded-lg border border-outline-variant/30 flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm text-red-600">picture_as_pdf</span>
                    Export PDF
                </a>
                <a href="#slave-matrix" class="px-4 py-2 bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-xs font-bold rounded-lg border border-outline-variant/30 flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm">grid_view</span>
                    Alokasi Slave ID
                </a>
                <a href="{{ route('assets.infrastructure') }}" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-xs font-bold rounded-lg shadow-sm flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm">hub</span>
                    Infrastruktur Gateway & Bus
                </a>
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

        <!-- KPI Metrics -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Total Terdaftar</span>
                <span class="text-2xl font-black text-on-surface mt-1 block font-mono">{{ $totalDevices }}</span>
                <span class="text-[10px] text-outline mt-0.5 block">22 Meter + Sensor</span>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Telemetri Online</span>
                <span class="text-2xl font-black text-secondary mt-1 block font-mono">{{ $onlineDevices }}</span>
                <span class="text-[10px] text-secondary mt-0.5 block flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Stream Aktif
                </span>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Telemetri Offline</span>
                <span class="text-2xl font-black text-outline mt-1 block font-mono">{{ $offlineDevices }}</span>
                <span class="text-[10px] text-outline mt-0.5 block">Tidak Terbaca</span>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Belum Terverifikasi</span>
                <span class="text-2xl font-black text-amber-600 mt-1 block font-mono">{{ $unverifiedDevices }}</span>
                <span class="text-[10px] text-amber-700/80 mt-0.5 block">NOT VERIFIED</span>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Unassigned Bus</span>
                <span class="text-2xl font-black text-primary mt-1 block font-mono">{{ $unassignedDevices }}</span>
                <span class="text-[10px] text-outline mt-0.5 block">Belum Ditautkan</span>
            </div>

            <div class="bg-surface-container-lowest p-4 rounded-xl border border-surface-container-low shadow-sm">
                <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Status Enabled</span>
                <span class="text-2xl font-black text-on-surface mt-1 block font-mono">{{ $activeDevices }}</span>
                <span class="text-[10px] text-outline mt-0.5 block">Sistem Master</span>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-4">
            <form method="GET" action="{{ route('assets.devices') }}" class="space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    
                    <!-- Search Input -->
                    <div class="lg:col-span-2">
                        <label class="block font-bold text-outline uppercase tracking-wider mb-1">Cari Perangkat / Mesin</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-sm">search</span>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama meter, kode mesin (PM-XX), Slave ID..." class="w-full bg-surface border border-outline-variant/60 rounded-lg pl-9 pr-3 py-2 text-on-surface outline-none focus:border-primary">
                        </div>
                    </div>

                    <!-- Type Filter -->
                    <div>
                        <label class="block font-bold text-outline uppercase tracking-wider mb-1">Tipe Perangkat</label>
                        <select name="type" class="w-full bg-surface border border-outline-variant/60 rounded-lg px-3 py-2 text-on-surface outline-none focus:border-primary">
                            <option value="">Semua Tipe</option>
                            <option value="power_meter" @selected(request('type') == 'power_meter')>Power Meter</option>
                            <option value="temperature_sensor" @selected(request('type') == 'temperature_sensor')>Sensor Suhu (SHT40)</option>
                            <option value="humidity_sensor" @selected(request('type') == 'humidity_sensor')>Sensor Kelembaban</option>
                        </select>
                    </div>

                    <!-- Gateway Filter -->
                    <div>
                        <label class="block font-bold text-outline uppercase tracking-wider mb-1">Gateway</label>
                        <select name="gateway_id" class="w-full bg-surface border border-outline-variant/60 rounded-lg px-3 py-2 text-on-surface outline-none focus:border-primary">
                            <option value="">Semua Gateway</option>
                            @foreach($gateways as $gw)
                                <option value="{{ $gw->id }}" @selected(request('gateway_id') == $gw->id)>{{ $gw->name }} ({{ $gw->ip_address }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Bus Filter -->
                    <div>
                        <label class="block font-bold text-outline uppercase tracking-wider mb-1">RS485 Bus</label>
                        <select name="rs485_bus_id" class="w-full bg-surface border border-outline-variant/60 rounded-lg px-3 py-2 text-on-surface outline-none focus:border-primary">
                            <option value="">Semua Bus</option>
                            @foreach($allBuses as $b)
                                <option value="{{ $b->id }}" @selected(request('rs485_bus_id') == $b->id)>{{ $b->bus_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Telemetry Communication Status Filter -->
                    <div>
                        <label class="block font-bold text-outline uppercase tracking-wider mb-1">Telemetri Live</label>
                        <select name="communication_status" class="w-full bg-surface border border-outline-variant/60 rounded-lg px-3 py-2 text-on-surface outline-none focus:border-primary">
                            <option value="">Semua Status</option>
                            <option value="online" @selected(request('communication_status') === 'online')>Online (Aktual)</option>
                            <option value="offline" @selected(request('communication_status') === 'offline')>Offline</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-surface-container-low">
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="verification_status" value="NOT_VERIFIED" @checked(request('verification_status') === 'NOT_VERIFIED') class="rounded border-outline-variant text-primary focus:ring-0">
                            <span class="text-outline font-bold">Hanya yang belum diverifikasi (NOT VERIFIED)</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        @if(request()->hasAny(['search', 'type', 'gateway_id', 'rs485_bus_id', 'communication_status', 'verification_status']))
                            <a href="{{ route('assets.devices') }}" class="px-3 py-1.5 text-outline hover:text-on-surface font-bold text-xs">Reset Filter</a>
                        @endif
                        <button type="submit" class="px-4 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm">filter_alt</span>
                            Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Devices Inventory Table -->
        <div class="bg-surface-container-lowest rounded-2xl border border-surface-container-low shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold tracking-tight text-on-surface uppercase">Daftar Inventaris Perangkat</h3>
                    <span class="text-[10px] font-bold text-outline bg-surface-container-high px-2 py-0.5 rounded-full">
                        {{ $devices->total() }} unit ditemukan
                    </span>
                </div>
                <a href="{{ route('assets.devices.pdf', request()->query()) }}" target="_blank" class="px-3 py-1.5 bg-surface hover:bg-surface-container-high text-on-surface text-xs font-bold rounded-lg border border-outline-variant/30 flex items-center gap-1.5 transition-all">
                    <span class="material-symbols-outlined text-sm text-red-600">picture_as_pdf</span>
                    Unduh PDF
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-surface-container-low text-[10px] font-black text-on-surface-variant uppercase tracking-widest border-b border-surface-container-low">
                            <th class="px-6 py-4">Slave ID</th>
                            <th class="px-6 py-4">Nama Perangkat & Tipe</th>
                            <th class="px-6 py-4">Mesin / Area</th>
                            <th class="px-6 py-4">Gateway & RS485 Bus</th>
                            <th class="px-6 py-4 text-center">Verifikasi</th>
                            <th class="px-6 py-4 text-center">Telemetri Live</th>
                            <th class="px-6 py-4">Waktu Terakhir</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container-low">
                        @forelse($devices as $device)
                        <tr class="hover:bg-surface-container-low/40 transition-colors">
                            <!-- Slave ID -->
                            <td class="px-6 py-4 font-mono font-black text-sm text-primary">
                                {{ $device->slave_id }}
                            </td>

                            <!-- Device Name & Type -->
                            <td class="px-6 py-4">
                                <a href="{{ route('assets.devices.show', $device->id) }}" class="font-bold text-on-surface hover:text-primary transition-colors text-sm">
                                    {{ $device->name }}
                                </a>
                                <div class="flex items-center gap-2 mt-0.5">
                                    @if($device->type === 'power_meter')
                                        <span class="text-[10px] text-sky-700 bg-sky-50 dark:bg-sky-950/40 px-1.5 py-0.5 rounded border border-sky-100 dark:border-sky-800 font-medium">
                                            Power Meter
                                        </span>
                                    @elseif($device->type === 'temperature_sensor')
                                        <span class="text-[10px] text-orange-700 bg-orange-50 dark:bg-orange-950/40 px-1.5 py-0.5 rounded border border-orange-100 dark:border-orange-800 font-medium">
                                            Sensor Suhu (SHT40)
                                        </span>
                                    @else
                                        <span class="text-[10px] text-outline font-mono">{{ $device->type }}</span>
                                    @endif
                                    <span class="text-[10px] text-outline font-mono">{{ $device->communication_type }}</span>
                                </div>
                            </td>

                            <!-- Machine -->
                            <td class="px-6 py-4">
                                @if($device->machine)
                                    <div class="font-bold text-on-surface">{{ $device->machine->code }}</div>
                                    <div class="text-[10px] text-outline">{{ $device->machine->name }}</div>
                                @else
                                    <span class="text-outline italic text-[11px]">Unlinked Machine</span>
                                @endif
                            </td>

                            <!-- Gateway & RS485 Bus -->
                            <td class="px-6 py-4">
                                @if($device->rs485Bus)
                                    <div class="font-bold text-on-surface flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[14px] text-primary">hub</span>
                                        {{ $device->rs485Bus->gateway?->name ?: 'Gateway' }}
                                    </div>
                                    <div class="text-[10px] text-outline font-mono mt-0.5">
                                        {{ $device->rs485Bus->bus_name }} ({{ $device->rs485Bus->gateway?->ip_address }})
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                                        Belum Ditautkan ke Bus
                                    </span>
                                @endif
                            </td>

                            <!-- Verification Status -->
                            <td class="px-6 py-4 text-center">
                                @if($device->verification_status === 'VERIFIED')
                                    <span class="px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-bold text-[10px] uppercase tracking-wide inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">verified</span> Verified
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-surface-container-highest text-outline font-bold text-[10px] uppercase tracking-wide">
                                        Not Verified
                                    </span>
                                @endif
                            </td>

                            <!-- Telemetry Live Status -->
                            <td class="px-6 py-4 text-center">
                                @if($device->is_online)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary/10 text-secondary font-bold text-[10px] uppercase">
                                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-surface-container-high text-outline font-bold text-[10px] uppercase">
                                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                        Offline
                                    </span>
                                @endif
                            </td>

                            <!-- Last Seen -->
                            <td class="px-6 py-4 font-mono text-[11px] text-outline">
                                {{ $device->last_seen_at ? $device->last_seen_at->format('Y-m-d H:i') : '-' }}
                            </td>

                            <!-- Actions -->
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('assets.devices.show', $device->id) }}" class="p-1.5 text-primary hover:bg-primary/10 rounded-lg transition-all" title="Detail Perangkat & Dokumen Teknis">
                                        <span class="material-symbols-outlined text-lg">visibility</span>
                                    </a>
                                    <button onclick="openEditDeviceModal({{ json_encode($device) }})" class="p-1.5 text-outline hover:text-on-surface hover:bg-surface-container-high rounded-lg transition-all" title="Ubah Konfigurasi / Bus">
                                        <span class="material-symbols-outlined text-lg">settings</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-outline">
                                <span class="material-symbols-outlined text-4xl text-outline/40 mb-2">search_off</span>
                                <p class="text-xs">Tidak ada perangkat yang sesuai dengan filter pencarian.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($devices->hasPages())
                <div class="p-4 border-t border-surface-container-low">
                    {{ $devices->links() }}
                </div>
            @endif
        </div>

        <!-- Slave ID Availability Matrix Section -->
        <div id="slave-matrix" class="bg-surface-container-lowest p-6 rounded-2xl border border-surface-container-low shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-surface-container-low pb-4">
                <div>
                    <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">view_comfy</span>
                        Peta Ketersediaan Slave ID per RS485 Bus
                    </h3>
                    <p class="text-xs text-outline mt-0.5">
                        Memvisualisasikan alamat bus serial untuk mencegah bentrok Slave ID ganda dalam satu jaringan kabel fisik.
                    </p>
                </div>

                <!-- Bus Switcher Form -->
                <form method="GET" action="{{ route('assets.devices') }}#slave-matrix" class="flex items-center gap-2 text-xs">
                    <label class="font-bold text-outline">Pilih Bus:</label>
                    <select name="availability_bus_id" onchange="this.form.submit()" class="bg-surface border border-outline-variant/60 rounded-lg px-3 py-1.5 text-on-surface font-bold outline-none focus:border-primary">
                        @foreach($allBuses as $b)
                            <option value="{{ $b->id }}" @selected($selectedBusId == $b->id)>
                                {{ $b->bus_name }} ({{ $b->gateway?->name }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <!-- Legend -->
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded bg-secondary-container border border-secondary text-secondary font-mono text-[9px] flex items-center justify-center font-bold">1</span>
                    <span class="font-bold text-on-surface">Terdaftar & Terverifikasi (VERIFIED)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded bg-amber-100 border border-amber-500 text-amber-800 font-mono text-[9px] flex items-center justify-center font-bold">2</span>
                    <span class="font-bold text-on-surface">Terdaftar tapi Belum Terverifikasi (NOT VERIFIED)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3.5 h-3.5 rounded bg-surface border-2 border-dashed border-outline-variant/60 text-outline font-mono text-[9px] flex items-center justify-center font-bold">3</span>
                    <span class="text-outline">Belum Terdaftar di Database (Perlu konfirmasi fisik sebelum dipakai)</span>
                </div>
            </div>

            <!-- Matrix Grid (1 to 32+) -->
            <div class="grid grid-cols-4 sm:grid-cols-8 md:grid-cols-12 lg:grid-cols-16 gap-2">
                @foreach($slaveMap as $addr => $info)
                    @if($info['status'] === 'verified')
                        <div class="p-2.5 rounded-xl bg-secondary-container/40 border border-secondary text-center space-y-1 relative group cursor-pointer hover:shadow-md transition-all">
                            <span class="text-[10px] font-mono font-black text-secondary uppercase block">Slave {{ $addr }}</span>
                            <span class="text-[9px] font-bold text-on-surface truncate block" title="{{ $info['device']->name }}">
                                {{ $info['device']->machine?->code ?: $info['device']->name }}
                            </span>
                            <span class="w-1.5 h-1.5 rounded-full bg-secondary mx-auto block"></span>
                        </div>
                    @elseif($info['status'] === 'unverified')
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-400 text-center space-y-1 relative group cursor-pointer hover:shadow-md transition-all">
                            <span class="text-[10px] font-mono font-black text-amber-700 dark:text-amber-400 uppercase block">Slave {{ $addr }}</span>
                            <span class="text-[9px] font-bold text-on-surface truncate block" title="{{ $info['device']->name }}">
                                {{ $info['device']->machine?->code ?: $info['device']->name }}
                            </span>
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mx-auto block"></span>
                        </div>
                    @else
                        <div class="p-2.5 rounded-xl bg-surface border-2 border-dashed border-outline-variant/40 text-center space-y-1 opacity-60 hover:opacity-100 transition-opacity">
                            <span class="text-[10px] font-mono font-bold text-outline block">ID {{ $addr }}</span>
                            <span class="text-[9px] text-outline/60 italic block">Belum Terdaftar</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-outline-variant mx-auto block"></span>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

    </div>
</main>

<!-- Modal: Edit / Configure Device -->
<div id="editDeviceModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">tune</span>
                Konfigurasi Parameter Perangkat
            </h3>
            <button onclick="closeEditDeviceModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.devices.update') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="device_id" id="modal_device_id">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Perangkat</label>
                    <input type="text" name="name" id="modal_device_name" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Mesin Terkait</label>
                    <select name="machine_id" id="modal_machine_id" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                        <option value="">-- Tidak Terhubung ke Mesin --</option>
                        @foreach($machines as $m)
                            <option value="{{ $m->id }}">{{ $m->code }} - {{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">RS485 Bus & Gateway</label>
                    <select name="rs485_bus_id" id="modal_bus_id" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="">-- Unassigned (Tanpa Bus) --</option>
                        @foreach($allBuses as $b)
                            <option value="{{ $b->id }}">{{ $b->bus_name }} ({{ $b->gateway?->ip_address }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Modbus Slave ID</label>
                    <input type="number" name="slave_id" id="modal_slave_id" required min="1" max="247" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono font-bold text-primary outline-none focus:border-primary">
                    <p class="text-[9px] text-outline mt-1">Harus unik dalam bus serial RS485 yang dipilih.</p>
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Polling Interval (Detik)</label>
                    <input type="number" name="polling_interval" id="modal_polling_interval" value="60" min="5" max="3600" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Manufaktur / Pabrikan</label>
                    <input type="text" name="manufacturer" id="modal_manufacturer" placeholder="Schneider / SHT / dll" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Model / Tipe Unit</label>
                    <input type="text" name="model" id="modal_model" placeholder="PM2220 / SHT40 / dll" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nomor Seri Fisik (Serial No)</label>
                    <input type="text" name="serial_number" id="modal_serial_number" placeholder="SN12345..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>

                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi Konfigurasi</label>
                    <select name="verification_status" id="modal_verification_status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED">NOT_VERIFIED</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Alasan / Catatan Perubahan (Audit Trail)</label>
                    <input type="text" name="audit_reason" placeholder="Contoh: Penugasan bus serial sesuai SOP..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeEditDeviceModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditDeviceModal(dev) {
        document.getElementById('modal_device_id').value = dev.id;
        document.getElementById('modal_device_name').value = dev.name || '';
        document.getElementById('modal_machine_id').value = dev.machine_id || '';
        document.getElementById('modal_bus_id').value = dev.rs485_bus_id || '';
        document.getElementById('modal_slave_id').value = dev.slave_id || '';
        document.getElementById('modal_polling_interval').value = dev.polling_interval || 60;
        document.getElementById('modal_manufacturer').value = dev.manufacturer || '';
        document.getElementById('modal_model').value = dev.model || '';
        document.getElementById('modal_serial_number').value = dev.serial_number || '';
        document.getElementById('modal_verification_status').value = dev.verification_status || 'NOT_VERIFIED';
        document.getElementById('editDeviceModal').classList.remove('hidden');
    }
    function closeEditDeviceModal() {
        document.getElementById('editDeviceModal').classList.add('hidden');
    }
</script>
@endsection
