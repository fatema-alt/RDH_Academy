<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCode extends Model
{
    protected $fillable = [
        'code', 'user_id', 'referrer_name', 'reward_type', 'reward_value', 'conversions_count', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'reward_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
