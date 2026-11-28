<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gateway extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tcp_port' => 'integer',
        'rfc2217_enabled' => 'boolean',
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
     * RS485 buses connected to this gateway.
     */
    public function rs485Buses()
    {
        return $this->hasMany(Rs485Bus::class);
    }

    /**
     * Alias for rs485Buses.
     */
    public function buses()
    {
        return $this->hasMany(Rs485Bus::class);
    }

    /**
     * Devices reachable via all buses of this gateway.
     */
    public function devices()
    {
        return $this->hasManyThrough(Device::class, Rs485Bus::class, 'gateway_id', 'rs485_bus_id');
    }
}
