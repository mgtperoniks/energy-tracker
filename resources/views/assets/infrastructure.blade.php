@extends('layouts.app')

@section('content')
<main class="md:ml-64 pt-16 pb-20 md:pb-8 min-h-screen bg-surface">
    <div class="p-6 md:p-8 max-w-7xl mx-auto space-y-8">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-2xl">hub</span>
                    <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Communication Infrastructure</h1>
                </div>
                <p class="text-on-surface-variant text-sm mt-1">
                    Inventarisasi Gateway Ethernet (USR-TCP232), jaringan serial RS485 Bus, dan pemetaan perangkat fisik pabrik.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('assets.devices') }}" class="px-4 py-2 bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-xs font-bold rounded-lg border border-outline-variant/30 flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm">devices</span>
                    Device Registry
                </a>
                <button onclick="openAddGatewayModal()" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-xs font-bold rounded-lg shadow-sm flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-sm">add_circle</span>
                    Tambah Gateway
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

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Total Gateways</div>
                <div class="text-2xl font-black text-on-surface mt-1 font-mono">{{ $totalGateways }}</div>
                <div class="text-[11px] text-outline mt-1">4 Unit Terpasang</div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Gateway Aktif</div>
                <div class="text-2xl font-black text-secondary mt-1 font-mono">{{ $activeGateways }}</div>
                <div class="text-[11px] text-secondary mt-1">Jalur Utama Online</div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Offline / Proyek</div>
                <div class="text-2xl font-black text-amber-600 mt-1 font-mono">{{ $offlineGateways }}</div>
                <div class="text-[11px] text-amber-700/80 mt-1">10.88.8.19 (Pembangunan)</div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">RS485 Bus</div>
                <div class="text-2xl font-black text-primary mt-1 font-mono">{{ $totalBuses }}</div>
                <div class="text-[11px] text-outline mt-1">Segmentasi Serial</div>
            </div>

            <div class="bg-surface-container-lowest p-5 rounded-xl border border-surface-container-low shadow-sm">
                <div class="text-[10px] font-bold text-outline uppercase tracking-wider">Perangkat Terhubung</div>
                <div class="text-2xl font-black text-on-surface mt-1 font-mono">{{ $totalConnectedDevices }}</div>
                <div class="text-[11px] text-outline mt-1">Mapped ke Bus Fisik</div>
            </div>
        </div>

        <!-- Reference Alert -->
        <div class="p-4 bg-primary/5 rounded-xl border border-primary/15 flex items-start gap-4">
            <span class="material-symbols-outlined text-primary text-2xl mt-0.5">info</span>
            <div class="text-xs text-on-surface-variant leading-relaxed space-y-1">
                <div class="font-bold text-primary">Standar SOP Commissioning PM2220 & USR Gateway:</div>
                <p>
                    <strong>Serial Port:</strong> Baudrate <code>9600</code>, Data Bits <code>8</code>, Parity <code>None</code>, Stop Bits <code>1</code>.
                    <strong>Gateway Network:</strong> Local Port <code>502</code>, Work Mode <code>TCP Server</code>, Similar RFC2217 <code>OFF</code>, Modbus Type <code>Modbus TCP/RTU</code>.
                    <em>Catatan:</em> Konfigurasi yang belum diverifikasi di lapangan ditandai dengan status <strong>NOT VERIFIED</strong>.
                </p>
            </div>
        </div>

        <!-- Gateway Cards List -->
        <div class="space-y-6">
            @foreach($gateways as $gateway)
            <div class="bg-surface-container-lowest rounded-2xl border border-surface-container-low shadow-sm overflow-hidden transition-all hover:border-outline-variant/40">
                
                <!-- Gateway Header -->
                <div class="p-6 bg-surface-container-low/40 border-b border-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold">
                            <span class="material-symbols-outlined">router</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-lg font-bold text-on-surface tracking-tight">{{ $gateway->name }}</h2>
                                @if($gateway->status === 'ACTIVE')
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-bold uppercase tracking-wide">
                                        Active
                                    </span>
                                @elseif($gateway->status === 'TEMPORARY_OFFLINE')
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase tracking-wide">
                                        Temporary Offline
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high text-outline text-[10px] font-bold uppercase tracking-wide">
                                        {{ $gateway->status }}
                                    </span>
                                @endif

                                @if($gateway->verification_status === 'VERIFIED')
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold uppercase tracking-wide flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">verified</span> Verified
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container-highest text-outline text-[10px] font-bold uppercase tracking-wide">
                                        Not Verified
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-outline flex items-center gap-3 mt-1 font-mono">
                                <span>IP: <strong class="text-on-surface">{{ $gateway->ip_address }}</strong></span>
                                <span>•</span>
                                <span>MAC: <strong class="text-on-surface">{{ $gateway->mac_address ?: 'UNKNOWN' }}</strong></span>
                                <span>•</span>
                                <span>Port: <strong class="text-on-surface">{{ $gateway->tcp_port ?: '502' }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button onclick="openAddBusModal({{ $gateway->id }}, '{{ addslashes($gateway->name) }}')" class="px-3 py-1.5 bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-xs font-bold rounded-lg border border-outline-variant/30 flex items-center gap-1.5 transition-all">
                            <span class="material-symbols-outlined text-sm">playlist_add</span>
                            Tambah Bus
                        </button>
                        <button onclick="openEditGatewayModal({{ json_encode($gateway) }})" class="p-2 text-primary hover:bg-primary/10 rounded-lg transition-all" title="Edit Gateway">
                            <span class="material-symbols-outlined text-lg">edit</span>
                        </button>
                    </div>
                </div>

                <!-- Gateway Specs Grid -->
                <div class="p-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 bg-surface/30 border-b border-surface-container-low text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Manufacturer / Model</span>
                        <span class="font-bold text-on-surface mt-0.5 block">{{ $gateway->manufacturer ?: 'USR IOT' }} ({{ $gateway->model ?: 'USR-TCP232' }})</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Connection Mode</span>
                        <span class="font-bold text-on-surface mt-0.5 block font-mono">{{ strtoupper(str_replace('_', ' ', $gateway->connection_mode)) }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Work Mode</span>
                        <span class="font-bold text-on-surface mt-0.5 block font-mono">{{ $gateway->work_mode ?: 'TCP Server (SOP)' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">RFC2217 Status</span>
                        <span class="font-bold text-on-surface mt-0.5 block">
                            @if($gateway->rfc2217_enabled === false)
                                <span class="text-secondary font-bold">OFF (SOP Passed)</span>
                            @elseif($gateway->rfc2217_enabled === true)
                                <span class="text-error font-bold">ON (Warning)</span>
                            @else
                                <span class="text-outline">UNKNOWN</span>
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Modbus Conversion</span>
                        <span class="font-bold text-on-surface mt-0.5 block font-mono">{{ $gateway->modbus_conversion_mode ?: 'Modbus TCP/RTU' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-outline uppercase tracking-wider block">Physical Location</span>
                        <span class="font-bold text-on-surface mt-0.5 block truncate" title="{{ $gateway->location }}">{{ $gateway->location ?: 'Not specified' }}</span>
                    </div>
                </div>

                @if($gateway->notes)
                <div class="px-6 py-2.5 bg-amber-50/40 dark:bg-amber-950/20 text-amber-800 dark:text-amber-300 text-xs flex items-center gap-2 border-b border-amber-100 dark:border-amber-900/30">
                    <span class="material-symbols-outlined text-sm">info</span>
                    <span><strong>Catatan:</strong> {{ $gateway->notes }}</span>
                </div>
                @endif

                <!-- Connected RS485 Buses -->
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xs font-black uppercase tracking-wider text-outline flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">linear_scale</span>
                            Connected RS485 Buses ({{ $gateway->rs485Buses->count() }})
                        </h3>
                    </div>

                    @if($gateway->rs485Buses->isEmpty())
                        <div class="p-6 text-center border-2 border-dashed border-outline-variant/30 rounded-xl">
                            <p class="text-xs text-outline italic">Belum ada RS485 Bus yang didaftarkan untuk gateway ini.</p>
                            <button onclick="openAddBusModal({{ $gateway->id }}, '{{ addslashes($gateway->name) }}')" class="mt-2 text-xs font-bold text-primary hover:underline">
                                + Daftarkan Bus RS485 Sekarang
                            </button>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach($gateway->rs485Buses as $bus)
                            <div class="p-4 rounded-xl border border-surface-container-low bg-surface-container-low/20 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-surface-container-high flex items-center justify-center font-mono font-bold text-xs text-primary">
                                            {{ $bus->physical_port ?: 'P1' }}
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="text-sm font-bold text-on-surface">{{ $bus->bus_name }}</h4>
                                                @if($bus->verification_status === 'VERIFIED')
                                                    <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[9px] font-bold uppercase tracking-wider">
                                                        VERIFIED
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-surface-container-highest text-outline text-[9px] font-bold uppercase tracking-wider">
                                                        NOT VERIFIED
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-outline font-mono mt-0.5">
                                                Protocol: {{ $bus->protocol }} • Timeout: {{ $bus->timeout_ms ?: 1000 }}ms
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Serial SOP vs Actual Comparison -->
                                    <div class="flex items-center gap-3 bg-surface-container-lowest px-3 py-1.5 rounded-lg border border-surface-container-low text-[11px]">
                                        <div class="text-right">
                                            <span class="text-[9px] text-outline font-bold uppercase block">SOP Standard</span>
                                            <span class="font-mono font-bold text-on-surface">{{ $bus->standard_baudrate ?: 9600 }} / {{ $bus->standard_parity ?: 'NONE' }} / {{ $bus->standard_data_bits ?: 8 }}-{{ $bus->standard_stop_bits ?: 1 }}</span>
                                        </div>
                                        <span class="text-outline/40">|</span>
                                        <div>
                                            <span class="text-[9px] text-outline font-bold uppercase block">Actual Serial Config</span>
                                            <span class="font-mono font-bold @if($bus->baudrate) text-secondary @else text-amber-600 @endif">
                                                {{ $bus->baudrate ?: 'UNKNOWN' }} / {{ $bus->parity ?: 'UNKNOWN' }} / {{ $bus->data_bits ?: 8 }}-{{ $bus->stop_bits ?: 1 }}
                                            </span>
                                        </div>
                                        <button onclick="openEditBusModal({{ json_encode($bus) }})" class="p-1 hover:bg-primary/10 text-primary rounded" title="Edit Bus Config">
                                            <span class="material-symbols-outlined text-base">edit</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Connected Devices in this Bus -->
                                <div>
                                    <div class="text-[10px] font-bold text-outline uppercase tracking-wider mb-2">
                                        Connected Devices in this RS485 Bus ({{ $bus->devices->count() }}):
                                    </div>
                                    @if($bus->devices->isEmpty())
                                        <span class="text-xs text-outline italic">Belum ada perangkat yang ditautkan ke bus ini.</span>
                                    @else
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($bus->devices as $dev)
                                            <a href="{{ route('assets.devices.show', $dev->id) }}" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-surface-container-low hover:border-primary/40 transition-all text-xs group">
                                                <span class="w-5 h-5 rounded bg-primary/10 text-primary font-mono font-black text-[10px] flex items-center justify-center">
                                                    {{ $dev->slave_id }}
                                                </span>
                                                <span class="font-bold text-on-surface group-hover:text-primary transition-colors">
                                                    {{ $dev->name }}
                                                </span>
                                                @if($dev->machine)
                                                    <span class="text-[10px] text-outline">({{ $dev->machine->code }})</span>
                                                @endif
                                                @if($dev->is_online)
                                                    <span class="w-2 h-2 rounded-full bg-secondary" title="Online Telemetry"></span>
                                                @else
                                                    <span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-700" title="Offline"></span>
                                                @endif
                                            </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>
            @endforeach
        </div>

    </div>
</main>

<!-- Modal: Add Gateway -->
<div id="addGatewayModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">router</span>
                Tambah Gateway Baru
            </h3>
            <button onclick="closeAddGatewayModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.gateways.store') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Gateway</label>
                    <input type="text" name="name" required placeholder="Contoh: USR Wilayah 1" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">IP Address</label>
                    <input type="text" name="ip_address" required placeholder="10.88.8.XX" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">MAC Address</label>
                    <input type="text" name="mac_address" placeholder="D4-AD-20-..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">TCP Port (Default 502)</label>
                    <input type="number" name="tcp_port" value="502" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Operasional</label>
                    <select name="status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="TEMPORARY_OFFLINE">TEMPORARY_OFFLINE</option>
                        <option value="INACTIVE">INACTIVE</option>
                        <option value="UNKNOWN">UNKNOWN</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi</label>
                    <select name="verification_status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED">NOT_VERIFIED</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Lokasi Fisik</label>
                    <input type="text" name="location" placeholder="Lokasi panel tempat gateway dipasang" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Catatan</label>
                    <textarea name="notes" rows="2" placeholder="Catatan teknis..." class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary"></textarea>
                </div>
            </div>
            <input type="hidden" name="connection_mode" value="modbus_tcp">
            <input type="hidden" name="work_mode" value="TCP Server">
            <input type="hidden" name="modbus_conversion_mode" value="Modbus TCP/RTU">
            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeAddGatewayModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Simpan Gateway</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Gateway -->
<div id="editGatewayModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">edit</span>
                Edit Konfigurasi Gateway
            </h3>
            <button onclick="closeEditGatewayModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.gateways.update') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="id" id="edit_gw_id">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Gateway</label>
                    <input type="text" name="name" id="edit_gw_name" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">IP Address</label>
                    <input type="text" name="ip_address" id="edit_gw_ip" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">MAC Address</label>
                    <input type="text" name="mac_address" id="edit_gw_mac" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">TCP Port</label>
                    <input type="number" name="tcp_port" id="edit_gw_port" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Operasional</label>
                    <select name="status" id="edit_gw_status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="TEMPORARY_OFFLINE">TEMPORARY_OFFLINE</option>
                        <option value="INACTIVE">INACTIVE</option>
                        <option value="UNKNOWN">UNKNOWN</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi</label>
                    <select name="verification_status" id="edit_gw_verification" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED">NOT_VERIFIED</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Lokasi Fisik</label>
                    <input type="text" name="location" id="edit_gw_location" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Catatan</label>
                    <textarea name="notes" id="edit_gw_notes" rows="2" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface outline-none focus:border-primary"></textarea>
                </div>
            </div>
            <input type="hidden" name="connection_mode" value="modbus_tcp">
            <input type="hidden" name="work_mode" value="TCP Server">
            <input type="hidden" name="modbus_conversion_mode" value="Modbus TCP/RTU">
            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeEditGatewayModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Perbarui Gateway</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Bus -->
<div id="addBusModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-lg rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">playlist_add</span>
                Tambah RS485 Bus
            </h3>
            <button onclick="closeAddBusModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.buses.store') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="gateway_id" id="add_bus_gateway_id">
            <div class="p-3 bg-surface rounded-lg border border-surface-container-low text-outline">
                Gateway Target: <strong class="text-on-surface" id="add_bus_gateway_name"></strong>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Bus</label>
                    <input type="text" name="bus_name" required placeholder="Contoh: RS485 Bus 2 (Fitting Line)" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Port Fisik</label>
                    <input type="text" name="physical_port" value="Port 1 (RS485)" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Protokol</label>
                    <input type="text" name="protocol" value="Modbus RTU" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Baudrate Aktual</label>
                    <input type="number" name="baudrate" placeholder="Default: 9600" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Parity Aktual</label>
                    <select name="parity" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                        <option value="UNKNOWN">UNKNOWN</option>
                        <option value="NONE">NONE</option>
                        <option value="EVEN">EVEN</option>
                        <option value="ODD">ODD</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi</label>
                    <select name="verification_status" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED">NOT_VERIFIED</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>
            </div>
            <input type="hidden" name="standard_baudrate" value="9600">
            <input type="hidden" name="standard_parity" value="NONE">
            <input type="hidden" name="standard_data_bits" value="8">
            <input type="hidden" name="standard_stop_bits" value="1">
            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeAddBusModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Buat Bus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Bus -->
<div id="editBusModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-surface-container-lowest w-full max-w-lg rounded-2xl shadow-2xl border border-surface-container-low overflow-hidden animate-in zoom-in-95 duration-200">
        <div class="px-6 py-4 border-b border-surface-container-low bg-surface-container-low/30 flex justify-between items-center">
            <h3 class="text-sm font-bold text-on-surface uppercase flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">tune</span>
                Edit Konfigurasi Serial Bus
            </h3>
            <button onclick="closeEditBusModal()" class="text-outline hover:text-on-surface">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form method="POST" action="{{ route('assets.buses.update') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="id" id="edit_bus_id">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Nama Bus</label>
                    <input type="text" name="bus_name" id="edit_bus_name" required class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Port Fisik</label>
                    <input type="text" name="physical_port" id="edit_bus_port" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Protokol</label>
                    <input type="text" name="protocol" id="edit_bus_protocol" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Baudrate Aktual</label>
                    <input type="number" name="baudrate" id="edit_bus_baudrate" placeholder="9600 / kosong jika unknown" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Parity Aktual</label>
                    <select name="parity" id="edit_bus_parity" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                        <option value="UNKNOWN">UNKNOWN</option>
                        <option value="NONE">NONE</option>
                        <option value="EVEN">EVEN</option>
                        <option value="ODD">ODD</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Data Bits</label>
                    <input type="number" name="data_bits" id="edit_bus_data_bits" value="8" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Stop Bits</label>
                    <input type="number" name="stop_bits" id="edit_bus_stop_bits" value="1" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-mono outline-none focus:border-primary">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-outline uppercase tracking-wider mb-1">Status Verifikasi</label>
                    <select name="verification_status" id="edit_bus_verification" class="w-full bg-surface border border-outline-variant rounded-lg p-2.5 text-on-surface font-bold outline-none focus:border-primary">
                        <option value="NOT_VERIFIED">NOT_VERIFIED</option>
                        <option value="VERIFIED">VERIFIED</option>
                    </select>
                </div>
            </div>
            <div class="pt-4 flex justify-end gap-3 border-t border-surface-container-low">
                <button type="button" onclick="closeEditBusModal()" class="px-4 py-2 text-outline font-bold hover:bg-surface-container-high rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary/90">Perbarui Bus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddGatewayModal() {
        document.getElementById('addGatewayModal').classList.remove('hidden');
    }
    function closeAddGatewayModal() {
        document.getElementById('addGatewayModal').classList.add('hidden');
    }

    function openEditGatewayModal(gw) {
        document.getElementById('edit_gw_id').value = gw.id;
        document.getElementById('edit_gw_name').value = gw.name || '';
        document.getElementById('edit_gw_ip').value = gw.ip_address || '';
        document.getElementById('edit_gw_mac').value = gw.mac_address || '';
        document.getElementById('edit_gw_port').value = gw.tcp_port || 502;
        document.getElementById('edit_gw_status').value = gw.status || 'ACTIVE';
        document.getElementById('edit_gw_verification').value = gw.verification_status || 'NOT_VERIFIED';
        document.getElementById('edit_gw_location').value = gw.location || '';
        document.getElementById('edit_gw_notes').value = gw.notes || '';
        document.getElementById('editGatewayModal').classList.remove('hidden');
    }
    function closeEditGatewayModal() {
        document.getElementById('editGatewayModal').classList.add('hidden');
    }

    function openAddBusModal(gatewayId, gatewayName) {
        document.getElementById('add_bus_gateway_id').value = gatewayId;
        document.getElementById('add_bus_gateway_name').textContent = gatewayName;
        document.getElementById('addBusModal').classList.remove('hidden');
    }
    function closeAddBusModal() {
        document.getElementById('addBusModal').classList.add('hidden');
    }

    function openEditBusModal(bus) {
        document.getElementById('edit_bus_id').value = bus.id;
        document.getElementById('edit_bus_name').value = bus.bus_name || '';
        document.getElementById('edit_bus_port').value = bus.physical_port || '';
        document.getElementById('edit_bus_protocol').value = bus.protocol || 'Modbus RTU';
        document.getElementById('edit_bus_baudrate').value = bus.baudrate || '';
        document.getElementById('edit_bus_parity').value = bus.parity || 'UNKNOWN';
        document.getElementById('edit_bus_data_bits').value = bus.data_bits || 8;
        document.getElementById('edit_bus_stop_bits').value = bus.stop_bits || 1;
        document.getElementById('edit_bus_verification').value = bus.verification_status || 'NOT_VERIFIED';
        document.getElementById('editBusModal').classList.remove('hidden');
    }
    function closeEditBusModal() {
        document.getElementById('editBusModal').classList.add('hidden');
    }
</script>
@endsection
