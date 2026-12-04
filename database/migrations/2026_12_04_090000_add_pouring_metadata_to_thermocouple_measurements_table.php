<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('thermocouple_measurements', function (Blueprint $table) {
            $table->unsignedTinyInteger('pour_number')->nullable()->after('gun_number');
            $table->unsignedTinyInteger('furnace_number')->nullable()->after('pour_number');
            $table->unsignedTinyInteger('shift_number')->nullable()->after('furnace_number');
        });
    }

    public function down(): void
    {
        Schema::table('thermocouple_measurements', function (Blueprint $table) {
            $table->dropColumn(['pour_number', 'furnace_number', 'shift_number']);
        });
    }
};
