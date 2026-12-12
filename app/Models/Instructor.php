<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instructor extends Model
{
    protected $fillable = [
        'user_id', 'name', 'slug', 'title', 'bio', 'experience_years', 'photo', 'achievements', 'is_founder', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'achievements' => 'array',
            'is_founder' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
