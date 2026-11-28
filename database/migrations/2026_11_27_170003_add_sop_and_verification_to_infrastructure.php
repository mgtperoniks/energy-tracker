<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateways', function (Blueprint $table) {
            $table->string('mac_address', 50)->nullable()->after('ip_address');
            $table->string('work_mode', 50)->nullable()->after('connection_mode');
            $table->boolean('rfc2217_enabled')->nullable()->after('work_mode');
            $table->string('modbus_conversion_mode', 50)->nullable()->after('rfc2217_enabled');
            $table->string('verification_status', 50)->default('NOT_VERIFIED')->after('status');
            $table->timestamp('last_verified_at')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('last_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('rs485_buses', function (Blueprint $table) {
            $table->unsignedInteger('standard_baudrate')->nullable()->default(9600)->after('protocol');
            $table->string('standard_parity', 20)->nullable()->default('NONE')->after('standard_baudrate');
            $table->unsignedTinyInteger('standard_data_bits')->nullable()->default(8)->after('standard_parity');
            $table->unsignedTinyInteger('standard_stop_bits')->nullable()->default(1)->after('standard_data_bits');
            $table->timestamp('last_verified_at')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('last_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->timestamp('last_verified_at')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('last_verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['last_verified_at', 'verified_by']);
        });

        Schema::table('rs485_buses', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'standard_baudrate',
                'standard_parity',
                'standard_data_bits',
                'standard_stop_bits',
                'last_verified_at',
                'verified_by',
            ]);
        });

        Schema::table('gateways', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'mac_address',
                'work_mode',
                'rfc2217_enabled',
                'modbus_conversion_mode',
                'verification_status',
                'last_verified_at',
                'verified_by',
            ]);
        });
    }
};
