<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\Device;
use App\Models\Department;
use App\Models\Gateway;
use App\Models\Rs485Bus;
use App\Models\DeviceDocument;
use App\Models\DeviceConfigAudit;
use App\Rules\UniqueSlaveIdInBus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class AssetController extends Controller
{
    // ==========================================
    // 1. MACHINES & DEPARTMENTS
    // ==========================================

    public function machines()
    {
        $machines = Machine::with('location')->orderBy('code')->get();
        return view('assets.machines', compact('machines'));
    }

    public function updateMachine(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:machines,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50',
        ]);

        $machine = Machine::findOrFail($request->id);
        $machine->update([
            'name' => $request->name,
            'code' => $request->code,
        ]);

        return back()->with('success', "Machine {$machine->code} configuration updated.");
    }

    public function departments()
    {
        $departments = class_exists(Department::class) ? Department::all() : collect();
        return view('assets.departments', compact('departments'));
    }

    public function sensors()
    {
        return view('assets.sensors');
    }

    // ==========================================
    // 2. DEVICE INVENTORY & REGISTRY
    // ==========================================

    private function applyDeviceFilters($query, Request $request)
    {
        // Search Filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('slave_id', $search)
                  ->orWhereHas('machine', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        // Type Filter
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        // Gateway Filter
        if ($gatewayId = $request->input('gateway_id')) {
            $query->whereHas('rs485Bus', function ($bq) use ($gatewayId) {
                $bq->where('gateway_id', $gatewayId);
            });
        }

        // Bus Filter
        if ($busId = $request->input('rs485_bus_id')) {
            $query->where('rs485_bus_id', $busId);
        }

        // Communication Status Filter (Actual live telemetry)
        if ($request->has('communication_status') && $request->input('communication_status') !== '') {
            $isOnline = $request->input('communication_status') === 'online';
            $query->where('is_online', $isOnline);
        }

        // Verification Status Filter
        if ($verification = $request->input('verification_status')) {
            $query->where('verification_status', $verification);
        }

        return $query;
    }

    public function devices(Request $request)
    {
        $query = Device::with(['machine.location', 'rs485Bus.gateway']);

        $query = $this->applyDeviceFilters($query, $request);

        // Statistics
        $totalDevices = Device::count();
        $activeDevices = Device::where('status', true)->count();
        $onlineDevices = Device::where('is_online', true)->count();
        $offlineDevices = Device::where('is_online', false)->count();
        $unverifiedDevices = Device::where('verification_status', '!=', 'VERIFIED')->count();
        $unassignedDevices = Device::whereNull('rs485_bus_id')->count();

        // Slave ID Availability calculation for selected or first bus
        $allBuses = Rs485Bus::with('gateway')->orderBy('bus_name')->get();
        $selectedBusId = $request->input('availability_bus_id', $allBuses->first()?->id);
        
        $slaveMap = [];
        if ($selectedBusId) {
            $busDevices = Device::where('rs485_bus_id', $selectedBusId)
                ->get()
                ->keyBy('slave_id');

            // Standard Modbus range to display (1 to 32, plus any devices beyond 32)
            $maxSlave = max(32, $busDevices->keys()->max() ?? 32);
            for ($i = 1; $i <= $maxSlave; $i++) {
                if (isset($busDevices[$i])) {
                    $d = $busDevices[$i];
                    $slaveMap[$i] = [
                        'status' => $d->verification_status === 'VERIFIED' ? 'verified' : 'unverified',
                        'device' => $d,
                    ];
                } else {
                    $slaveMap[$i] = [
                        'status' => 'available',
                        'device' => null,
                    ];
                }
            }
        }

        $devices = $query->orderBy('rs485_bus_id')->orderBy('slave_id')->paginate(30)->withQueryString();
        $gateways = Gateway::orderBy('name')->get();
        $machines = Machine::orderBy('code')->get();

        return view('assets.devices', compact(
            'devices',
            'gateways',
            'allBuses',
            'machines',
            'totalDevices',
            'activeDevices',
            'onlineDevices',
            'offlineDevices',
            'unverifiedDevices',
            'unassignedDevices',
            'selectedBusId',
            'slaveMap'
        ));
    }

    public function exportPdf(Request $request)
    {
        $query = Device::with(['machine.location', 'rs485Bus.gateway']);

        $query = $this->applyDeviceFilters($query, $request);

        // Sort: assigned buses first (grouped by bus then slave ID), followed by unassigned
        $devices = $query->orderByRaw('CASE WHEN rs485_bus_id IS NULL THEN 1 ELSE 0 END')
                         ->orderBy('rs485_bus_id')
                         ->orderBy('slave_id')
                         ->get();

        // Compile human-readable filter descriptions for PDF header
        $activeFilters = [];
        if ($search = $request->input('search')) {
            $activeFilters[] = "Pencarian: '{$search}'";
        }
        if ($type = $request->input('type')) {
            $typeLabel = match ($type) {
                'power_meter' => 'Power Meter',
                'temperature_sensor' => 'Sensor Suhu (SHT40)',
                'humidity_sensor' => 'Sensor Kelembaban',
                default => $type
            };
            $activeFilters[] = "Tipe: {$typeLabel}";
        }
        if ($gatewayId = $request->input('gateway_id')) {
            $gw = Gateway::find($gatewayId);
            if ($gw) $activeFilters[] = "Gateway: {$gw->name} ({$gw->ip_address})";
        }
        if ($busId = $request->input('rs485_bus_id')) {
            $bus = Rs485Bus::find($busId);
            if ($bus) $activeFilters[] = "Bus: {$bus->bus_name}";
        }
        if ($request->has('communication_status') && $request->input('communication_status') !== '') {
            $activeFilters[] = "Telemetri: " . ($request->input('communication_status') === 'online' ? 'Online' : 'Offline');
        }
        if ($verification = $request->input('verification_status')) {
            $activeFilters[] = "Status: {$verification}";
        }

        $filterSummary = empty($activeFilters) ? 'Semua Perangkat Terdaftar' : implode(' | ', $activeFilters);

        $pdf = Pdf::loadView('exports.devices_registry_pdf', [
            'devices' => $devices,
            'filterSummary' => $filterSummary,
            'printedAt' => now('Asia/Jakarta'),
            'totalCount' => $devices->count(),
        ])
        ->setPaper('a4', 'landscape');

        $filename = 'device_communication_registry_' . now('Asia/Jakarta')->format('Ymd_His') . '.pdf';

        return $pdf->stream($filename);
    }

    // ==========================================
    // 3. DEVICE DETAIL
    // ==========================================

    public function deviceDetail($id)
    {
        $device = Device::with([
            'machine.location',
            'rs485Bus.gateway',
            'verifier',
            'documents.uploader',
            'configAudits.user',
            'powerReadingsRaw' => function ($q) {
                $q->orderBy('recorded_at', 'desc')->limit(15);
            }
        ])->findOrFail($id);

        $allBuses = Rs485Bus::with('gateway')->orderBy('bus_name')->get();
        $machines = Machine::orderBy('code')->get();

        return view('assets.device_detail', compact('device', 'allBuses', 'machines'));
    }

    public function updateDevice(Request $request)
    {
        $deviceId = $request->input('device_id');
        $device = Device::findOrFail($deviceId);
        $targetBusId = $request->filled('rs485_bus_id') ? (int)$request->input('rs485_bus_id') : null;

        $validated = $request->validate([
            'device_id' => 'required|exists:devices,id',
            'name' => 'required|string|max:255',
            'machine_id' => 'nullable|exists:machines,id',
            'rs485_bus_id' => 'nullable|exists:rs485_buses,id',
            'slave_id' => [
                'required',
                'integer',
                new UniqueSlaveIdInBus($targetBusId, (int)$deviceId),
            ],
            'manufacturer' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'polling_interval' => 'nullable|integer|min:5|max:3600',
            'verification_status' => 'required|in:VERIFIED,NOT_VERIFIED',
            'notes' => 'nullable|string',
        ]);

        $oldValues = $device->only([
            'name', 'machine_id', 'rs485_bus_id', 'slave_id',
            'manufacturer', 'model', 'serial_number', 'polling_interval',
            'verification_status', 'notes'
        ]);

        $updateData = [
            'name' => $validated['name'],
            'machine_id' => $validated['machine_id'] ?? null,
            'rs485_bus_id' => $targetBusId,
            'slave_id' => $validated['slave_id'],
            'manufacturer' => $validated['manufacturer'] ?? null,
            'model' => $validated['model'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'polling_interval' => $validated['polling_interval'] ?? 60,
            'verification_status' => $validated['verification_status'],
            'notes' => $validated['notes'] ?? null,
        ];

        // Track verifier if status changed to VERIFIED
        if ($validated['verification_status'] === 'VERIFIED') {
            $updateData['last_verified_at'] = now();
            $updateData['verified_by'] = auth()->id();
        } elseif ($validated['verification_status'] === 'NOT_VERIFIED') {
            $updateData['last_verified_at'] = null;
            $updateData['verified_by'] = null;
        }

        try {
            $device->update($updateData);

            // Log to dedicated DeviceConfigAudit
            DeviceConfigAudit::logChange(
                $device->id,
                'CONFIGURATION_UPDATE',
                $oldValues,
                $updateData,
                $request->input('audit_reason', 'Perubahan konfigurasi perangkat via web interface')
            );

            return back()->with('success', "Konfigurasi perangkat '{$device->name}' berhasil diperbarui.");
        } catch (\Illuminate\Database\QueryException $e) {
            // Handle race condition or unique composite collision gracefully
            if (str_contains($e->getMessage(), 'devices_rs485_bus_slave_unique')) {
                return back()->withInput()->withErrors([
                    'slave_id' => "Gagal menyimpan: Slave ID {$validated['slave_id']} sudah dipakai oleh perangkat lain pada bus yang dipilih (Database Unique Collision)."
                ]);
            }
            throw $e;
        }
    }

    // ==========================================
    // 4. INFRASTRUCTURE (GATEWAYS & BUSES)
    // ==========================================

    public function infrastructure(Request $request)
    {
        $gateways = Gateway::with(['rs485Buses.devices.machine'])->orderBy('ip_address')->get();

        $totalGateways = $gateways->count();
        $activeGateways = $gateways->where('status', 'ACTIVE')->count();
        $offlineGateways = $gateways->whereIn('status', ['INACTIVE', 'TEMPORARY_OFFLINE'])->count();
        $totalBuses = Rs485Bus::count();
        $totalConnectedDevices = Device::whereNotNull('rs485_bus_id')->count();

        return view('assets.infrastructure', compact(
            'gateways',
            'totalGateways',
            'activeGateways',
            'offlineGateways',
            'totalBuses',
            'totalConnectedDevices'
        ));
    }

    public function storeGateway(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'ip_address' => 'required|ip|unique:gateways,ip_address',
            'mac_address' => 'nullable|string|max:50',
            'manufacturer' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'tcp_port' => 'nullable|integer|min:1|max:65535',
            'connection_mode' => 'required|string|max:50',
            'work_mode' => 'nullable|string|max:50',
            'rfc2217_enabled' => 'nullable|boolean',
            'modbus_conversion_mode' => 'nullable|string|max:50',
            'status' => 'required|in:ACTIVE,INACTIVE,TEMPORARY_OFFLINE,UNKNOWN',
            'location' => 'nullable|string|max:255',
            'verification_status' => 'required|in:VERIFIED,NOT_VERIFIED',
            'notes' => 'nullable|string',
        ]);

        $validated['rfc2217_enabled'] = $request->has('rfc2217_enabled');
        if ($validated['verification_status'] === 'VERIFIED') {
            $validated['last_verified_at'] = now();
            $validated['verified_by'] = auth()->id();
        }

        Gateway::create($validated);

        return back()->with('success', "Gateway {$validated['name']} ({$validated['ip_address']}) berhasil didaftarkan.");
    }

    public function updateGateway(Request $request)
    {
        $id = $request->input('id');
        $gateway = Gateway::findOrFail($id);

        $validated = $request->validate([
            'id' => 'required|exists:gateways,id',
            'name' => 'required|string|max:100',
            'ip_address' => "required|ip|unique:gateways,ip_address,{$id}",
            'mac_address' => 'nullable|string|max:50',
            'manufacturer' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'tcp_port' => 'nullable|integer|min:1|max:65535',
            'connection_mode' => 'required|string|max:50',
            'work_mode' => 'nullable|string|max:50',
            'rfc2217_enabled' => 'nullable|boolean',
            'modbus_conversion_mode' => 'nullable|string|max:50',
            'status' => 'required|in:ACTIVE,INACTIVE,TEMPORARY_OFFLINE,UNKNOWN',
            'location' => 'nullable|string|max:255',
            'verification_status' => 'required|in:VERIFIED,NOT_VERIFIED',
            'notes' => 'nullable|string',
        ]);

        $validated['rfc2217_enabled'] = $request->has('rfc2217_enabled');
        if ($validated['verification_status'] === 'VERIFIED') {
            $validated['last_verified_at'] = now();
            $validated['verified_by'] = auth()->id();
        } else {
            $validated['last_verified_at'] = null;
            $validated['verified_by'] = null;
        }

        $gateway->update($validated);

        return back()->with('success', "Konfigurasi Gateway {$gateway->name} berhasil diperbarui.");
    }

    public function storeBus(Request $request)
    {
        $validated = $request->validate([
            'gateway_id' => 'required|exists:gateways,id',
            'bus_name' => 'required|string|max:100',
            'physical_port' => 'nullable|string|max:50',
            'protocol' => 'required|string|max:50',
            'standard_baudrate' => 'nullable|integer',
            'standard_parity' => 'nullable|string|max:20',
            'standard_data_bits' => 'nullable|integer',
            'standard_stop_bits' => 'nullable|integer',
            'baudrate' => 'nullable|integer',
            'parity' => 'nullable|string|max:20',
            'data_bits' => 'nullable|integer',
            'stop_bits' => 'nullable|integer',
            'timeout_ms' => 'nullable|integer',
            'verification_status' => 'required|in:VERIFIED,NOT_VERIFIED',
            'notes' => 'nullable|string',
        ]);

        if ($validated['verification_status'] === 'VERIFIED') {
            $validated['last_verified_at'] = now();
            $validated['verified_by'] = auth()->id();
        }

        Rs485Bus::create($validated);

        return back()->with('success', "RS485 Bus '{$validated['bus_name']}' berhasil dibuat.");
    }

    public function updateBus(Request $request)
    {
        $id = $request->input('id');
        $bus = Rs485Bus::findOrFail($id);

        $validated = $request->validate([
            'id' => 'required|exists:rs485_buses,id',
            'bus_name' => 'required|string|max:100',
            'physical_port' => 'nullable|string|max:50',
            'protocol' => 'required|string|max:50',
            'baudrate' => 'nullable|integer',
            'parity' => 'nullable|string|max:20',
            'data_bits' => 'nullable|integer',
            'stop_bits' => 'nullable|integer',
            'timeout_ms' => 'nullable|integer',
            'verification_status' => 'required|in:VERIFIED,NOT_VERIFIED',
            'notes' => 'nullable|string',
        ]);

        if ($validated['verification_status'] === 'VERIFIED') {
            $validated['last_verified_at'] = now();
            $validated['verified_by'] = auth()->id();
        } else {
            $validated['last_verified_at'] = null;
            $validated['verified_by'] = null;
        }

        $bus->update($validated);

        return back()->with('success', "Konfigurasi RS485 Bus '{$bus->bus_name}' berhasil diperbarui.");
    }

    // ==========================================
    // 5. TECHNICAL DOCUMENTS
    // ==========================================

    public function uploadDocument(Request $request, $deviceId = null)
    {
        $request->validate([
            'document' => 'required|file|max:15360|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt', // Max 15MB
            'title' => 'required|string|max:255',
            'document_type' => 'required|in:commissioning_sop,datasheet,user_manual,wiring_diagram,register_map,commissioning_report',
            'notes' => 'nullable|string',
        ]);

        $file = $request->file('document');
        $path = $file->store('device_documents', 'public');

        DeviceDocument::create([
            'device_id' => $deviceId ?: $request->input('device_id'),
            'rs485_bus_id' => $request->input('rs485_bus_id'),
            'gateway_id' => $request->input('gateway_id'),
            'title' => $request->input('title'),
            'document_type' => $request->input('document_type'),
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'uploaded_by' => auth()->id(),
            'notes' => $request->input('notes'),
        ]);

        return back()->with('success', "Dokumen teknis '{$request->input('title')}' berhasil diunggah.");
    }

    public function downloadDocument($id)
    {
        $doc = DeviceDocument::findOrFail($id);

        if (!Storage::disk('public')->exists($doc->file_path)) {
            return back()->with('error', "Berkas fisik dokumen tidak ditemukan pada penyimpanan.");
        }

        return Storage::disk('public')->download($doc->file_path, $doc->file_name);
    }

    public function deleteDocument($id)
    {
        $doc = DeviceDocument::findOrFail($id);

        if (Storage::disk('public')->exists($doc->file_path)) {
            Storage::disk('public')->delete($doc->file_path);
        }

        $title = $doc->title;
        $doc->delete();

        return back()->with('success', "Dokumen '{$title}' berhasil dihapus.");
    }
}
