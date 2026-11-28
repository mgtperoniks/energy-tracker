<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceConfigAudit extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper to log an audit trail entry.
     * Guaranteed never to log sensitive API tokens.
     */
    public static function logChange(int $deviceId, string $action, ?array $oldValues, ?array $newValues, ?string $notes = null, ?int $userId = null): self
    {
        // Strip sensitive fields
        $sanitize = function (?array $data) {
            if (!$data) return null;
            unset($data['api_token']);
            return $data;
        };

        return self::create([
            'device_id' => $deviceId,
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'old_values' => $sanitize($oldValues),
            'new_values' => $sanitize($newValues),
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
