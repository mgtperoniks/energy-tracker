<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flowmeter_readings', function (Blueprint $table) {
            $table->decimal('decoded_totalizer_m3', 16, 6)->nullable()->after('raw_registers_totalizer');
            $table->decimal('decoded_totalizer_liters', 16, 4)->nullable()->after('decoded_totalizer_m3');
            $table->string('decoder_version', 32)->nullable()->after('decoded_totalizer_liters');
        });
    }

    public function down(): void
    {
        Schema::table('flowmeter_readings', function (Blueprint $table) {
            $table->dropColumn([
                'decoded_totalizer_m3',
                'decoded_totalizer_liters',
                'decoder_version',
            ]);
        });
    }
};
