<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flowmeter_readings', function (Blueprint $table) {
            $table->id();
            $table->dateTime('recorded_at');
            $table->json('raw_registers_totalizer')->nullable();
            $table->unsignedInteger('dosing_count')->nullable();
            $table->string('communication_status', 32);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique('recorded_at', 'fm_readings_recorded_at_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flowmeter_readings');
    }
};
