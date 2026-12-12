<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegisteredDevice extends Model
{
    protected $fillable = [
        'user_id', 'device_token_hash', 'device_name', 'user_agent',
        'last_ip', 'registered_at', 'last_active_at', 'is_active', 'revoked_at', 'revoked_by',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'last_active_at' => 'datetime',
            'revoked_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function playbackSessions(): HasMany
    {
        return $this->hasMany(ActivePlaybackSession::class);
    }
}
