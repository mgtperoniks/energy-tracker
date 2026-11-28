<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniqueSlaveIdInBus implements ValidationRule
{
    protected ?int $busId;
    protected ?int $ignoreDeviceId;

    public function __construct(?int $busId, ?int $ignoreDeviceId = null)
    {
        $this->busId = $busId;
        $this->ignoreDeviceId = $ignoreDeviceId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($this->busId)) {
            return;
        }

        $query = DB::table('devices')
            ->where('rs485_bus_id', $this->busId)
            ->where('slave_id', $value);

        if ($this->ignoreDeviceId) {
            $query->where('id', '!=', $this->ignoreDeviceId);
        }

        if ($query->exists()) {
            $fail("Slave ID {$value} sudah terdaftar pada RS485 Bus yang sama.");
        }
    }
}
