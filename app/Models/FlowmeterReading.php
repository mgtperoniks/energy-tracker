<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlowmeterReading extends Model
{
    protected $fillable = [
        'recorded_at',
        'raw_registers_totalizer',
        'dosing_count',
        'communication_status',
        'error_message',
    ];

    protected $casts = [
        'recorded_at'             => 'datetime',
        'raw_registers_totalizer' => 'array',
        'dosing_count'            => 'integer',
    ];
}
