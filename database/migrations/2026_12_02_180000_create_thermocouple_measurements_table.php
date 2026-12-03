<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thermocouple Measurement Report (MVP)
 *
 * Isolated table for molten-metal thermocouple results read from the
 * controller at USR 10.88.8.16 (Slave 1, FC03 registers 0..2).
 *
 * NOTE: measurement_number rolls over 1..255 on the controller, so it is
 * deliberately NOT globally unique. The composite unique index below only
 * blocks exact replays (same number + timestamp), which is safe
 * across rollovers because measured_at will always differ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thermocouple_measurements', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('measurement_number');
            $table->unsignedSmallInteger('temperature_raw');
            $table->unsignedSmallInteger('gun_number')->nullable();
            $table->dateTime('measured_at');
            $table->timestamps();

            $table->index('measured_at', 'tc_meas_measured_at_idx');
            $table->unique(
                ['measurement_number', 'measured_at'],
                'tc_meas_exact_replay_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thermocouple_measurements');
    }
};
