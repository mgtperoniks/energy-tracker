<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlowmeterReading extends Model
{
    protected $fillable = [
        'recorded_at',
        'raw_registers_totalizer',
        'decoded_totalizer_m3',
        'decoded_totalizer_liters',
        'decoder_version',
        'dosing_count',
        'communication_status',
        'error_message',
    ];

    protected $casts = [
        'recorded_at'              => 'datetime',
        'raw_registers_totalizer'  => 'array',
        'decoded_totalizer_m3'     => 'float',
        'decoded_totalizer_liters' => 'float',
        'decoder_version'          => 'string',
        'dosing_count'             => 'integer',
    ];
}
