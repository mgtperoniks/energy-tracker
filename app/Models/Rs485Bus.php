<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rs485Bus extends Model
{
    use HasFactory;

    protected $table = 'rs485_buses';

    protected $guarded = ['id'];

    protected $casts = [
        'baudrate' => 'integer',
        'data_bits' => 'integer',
        'stop_bits' => 'integer',
        'timeout_ms' => 'integer',
        'standard_baudrate' => 'integer',
        'standard_data_bits' => 'integer',
        'standard_stop_bits' => 'integer',
        'last_verified_at' => 'datetime',
    ];

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents()
    {
        return $this->hasMany(DeviceDocument::class);
    }

    /**
     * The parent gateway managing this serial bus.
     */
    public function gateway()
    {
        return $this->belongsTo(Gateway::class);
    }

    /**
     * All devices communicating on this RS485 bus.
     */
    public function devices()
    {
        return $this->hasMany(Device::class, 'rs485_bus_id');
    }
}
