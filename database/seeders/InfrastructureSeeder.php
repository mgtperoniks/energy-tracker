<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Gateway;
use App\Models\Rs485Bus;

class InfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        $gateways = [
            [
                'name' => 'USR Wilayah 1',
                'ip_address' => '10.88.8.16',
                'mac_address' => 'D4-AD-20-E5-4A-26',
                'manufacturer' => 'USR IOT',
                'model' => 'USR-TCP232-304',
                'tcp_port' => 502,
                'connection_mode' => 'modbus_tcp',
                'work_mode' => 'TCP Server',
                'rfc2217_enabled' => false,
                'modbus_conversion_mode' => 'Modbus TCP/RTU',
                'status' => 'ACTIVE',
                'location' => 'Panel Wilayah 1',
                'verification_status' => 'NOT_VERIFIED',
                'notes' => 'Melayani PM-01, PM-03, PM-04, PM-05.',
            ],
            [
                'name' => 'USR Fitting',
                'ip_address' => '10.88.8.17',
                'mac_address' => 'D4-AD-20-E5-49-E0',
                'manufacturer' => 'USR IOT',
                'model' => 'USR-TCP232-304',
                'tcp_port' => 502,
                'connection_mode' => 'modbus_tcp',
                'work_mode' => 'TCP Server',
                'rfc2217_enabled' => false,
                'modbus_conversion_mode' => 'Modbus TCP/RTU',
                'status' => 'ACTIVE',
                'location' => 'Panel Area Fitting',
                'verification_status' => 'NOT_VERIFIED',
                'notes' => 'Melayani PM-06, PM-11, PM-13, dan SHT40 Lab.',
            ],
            [
                'name' => 'USR Gudang',
                'ip_address' => '10.88.8.18',
                'mac_address' => 'D4-AD-20-D0-EC-BE',
                'manufacturer' => 'USR IOT',
                'model' => 'USR-TCP232-304',
                'tcp_port' => 502,
                'connection_mode' => 'modbus_tcp',
                'work_mode' => 'TCP Server',
                'rfc2217_enabled' => false,
                'modbus_conversion_mode' => 'Modbus TCP/RTU',
                'status' => 'ACTIVE',
                'location' => 'Panel Gudang / Heat Treatment',
                'verification_status' => 'NOT_VERIFIED',
                'notes' => 'Melayani PM-17 (Heat Treatment 1) dan PM-18 (Heat Treatment 2 / Kimia Fitting).',
            ],
            [
                'name' => 'USR Gateway 04',
                'ip_address' => '10.88.8.19',
                'mac_address' => null, // UNKNOWN
                'manufacturer' => 'USR IOT',
                'model' => 'USR-TCP232-304',
                'tcp_port' => 502,
                'connection_mode' => 'modbus_tcp',
                'work_mode' => 'TCP Server',
                'rfc2217_enabled' => false,
                'modbus_conversion_mode' => 'Modbus TCP/RTU',
                'status' => 'TEMPORARY_OFFLINE',
                'location' => 'Gedung Kantor / Proyek',
                'verification_status' => 'NOT_VERIFIED',
                'notes' => 'Offline sementara karena pembangunan kantor. Menghubungkan PM-09 dan PM-10 saat aktif.',
            ],
        ];

        foreach ($gateways as $gwData) {
            $gateway = Gateway::firstOrCreate(
                ['ip_address' => $gwData['ip_address']],
                $gwData
            );

            // Create initial RS485 Bus 1 per gateway
            Rs485Bus::firstOrCreate(
                [
                    'gateway_id' => $gateway->id,
                    'bus_name' => "RS485 Bus 1 ({$gateway->name})",
                ],
                [
                    'physical_port' => 'Port 1 (RS485)',
                    'protocol' => 'Modbus RTU',
                    'standard_baudrate' => 9600,
                    'standard_parity' => 'NONE',
                    'standard_data_bits' => 8,
                    'standard_stop_bits' => 1,
                    'baudrate' => null, // Actual UNKNOWN until field verified
                    'parity' => 'UNKNOWN',
                    'data_bits' => 8,
                    'stop_bits' => 1,
                    'timeout_ms' => 1000,
                    'verification_status' => 'NOT_VERIFIED',
                    'notes' => "Jaringan daisy-chain RS485 utama terhubung ke gateway {$gateway->ip_address}",
                ]
            );
        }
    }
}
