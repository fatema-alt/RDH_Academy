<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IpChangeLog extends Model
{
    protected $fillable = [
        'user_id', 'registered_device_id', 'device_session_id',
        'previous_ip', 'current_ip', 'event', 'risk_level', 'alert_generated',
    ];

    protected function casts(): array
    {
        return ['alert_generated' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(RegisteredDevice::class, 'registered_device_id');
    }
}
