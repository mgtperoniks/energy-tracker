<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('rs485_bus_id')->nullable()->after('machine_id');
            $table->string('manufacturer', 100)->nullable()->after('type');
            $table->string('model', 100)->nullable()->after('manufacturer');
            $table->string('serial_number', 100)->nullable()->after('model');
            $table->unsignedInteger('polling_interval')->nullable()->after('communication_type');
            $table->string('verification_status', 50)->default('NOT_VERIFIED')->after('is_online');
            $table->text('notes')->nullable()->after('monitor_idle_consumption');

            $table->foreign('rs485_bus_id')
                ->references('id')
                ->on('rs485_buses')
                ->nullOnDelete();

            // Task 5: Unique constraint per bus (NULL bus_id allows duplicates across unassigned)
            $table->unique(['rs485_bus_id', 'slave_id'], 'devices_rs485_bus_slave_unique');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique('devices_rs485_bus_slave_unique');
            $table->dropForeign(['rs485_bus_id']);
            $table->dropColumn([
                'rs485_bus_id',
                'manufacturer',
                'model',
                'serial_number',
                'polling_interval',
                'verification_status',
                'notes',
            ]);
        });
    }
};
