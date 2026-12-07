<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThermocoupleMeasurement extends Model
{
    /** Valid raw temperature window accepted by the ingestion API. */
    public const TEMP_MIN = 1500;
    public const TEMP_MAX = 1800;

    /** Controller measurement counter range (rolls over). */
    public const NUMBER_MIN = 1;
    public const NUMBER_MAX = 255;

    /**
     * Window used to treat a resend of the same (number, temperature, gun)
     * as a duplicate. The counter needs ~4-5 days to roll over at
     * 50-60 measurements/day, so 12 hours is a safe dedup window.
     */
    public const DEDUP_WINDOW_HOURS = 12;

    protected $fillable = [
        'measurement_number',
        'temperature_raw',
        'gun_number',
        'pour_number',
        'furnace_number',
        'shift_number',
        'description',
        'measured_at',
    ];

    protected $casts = [
        'measurement_number' => 'integer',
        'temperature_raw'    => 'integer',
        'gun_number'         => 'integer',
        'pour_number'        => 'integer',
        'furnace_number'     => 'integer',
        'shift_number'       => 'integer',
        'measured_at'        => 'datetime',
    ];
}
