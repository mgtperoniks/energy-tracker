<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceDocument extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function rs485Bus()
    {
        return $this->belongsTo(Rs485Bus::class);
    }

    public function gateway()
    {
        return $this->belongsTo(Gateway::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    public function getDocumentTypeLabelAttribute(): string
    {
        return match($this->document_type) {
            'commissioning_sop' => 'SOP Commissioning',
            'datasheet' => 'Datasheet',
            'user_manual' => 'User Manual',
            'wiring_diagram' => 'Wiring Diagram',
            'register_map' => 'Modbus Register Map',
            'commissioning_report' => 'Commissioning Report',
            default => ucfirst(str_replace('_', ' ', $this->document_type)),
        };
    }
}
