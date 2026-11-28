<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rs485_buses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_id')->constrained('gateways')->onDelete('restrict');
            $table->string('bus_name', 100);
            $table->string('physical_port', 50)->nullable();
            $table->string('protocol', 50)->default('Modbus RTU');
            $table->unsignedInteger('baudrate')->nullable();
            $table->string('parity', 20)->nullable()->default('UNKNOWN');
            $table->unsignedTinyInteger('data_bits')->nullable();
            $table->unsignedTinyInteger('stop_bits')->nullable();
            $table->unsignedInteger('timeout_ms')->nullable();
            $table->string('verification_status', 50)->default('NOT_VERIFIED');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['gateway_id', 'bus_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rs485_buses');
    }
};
