<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivePlaybackSession extends Model
{
    protected $fillable = [
        'user_id', 'lesson_id', 'registered_device_id', 'session_token',
        'ip_address', 'started_at', 'last_heartbeat_at', 'expires_at', 'ended_at', 'end_reason',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'expires_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(RegisteredDevice::class, 'registered_device_id');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null && $this->expires_at->isFuture();
    }
}
