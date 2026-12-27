<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instructor extends Model
{
    protected $fillable = [
        'user_id', 'name', 'slug', 'email', 'phone', 'title', 'qualifications', 'specializations',
        'bio', 'experience_years', 'photo', 'achievements', 'is_founder', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'specializations' => 'array',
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

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function practicalAssessments(): HasMany
    {
        return $this->hasMany(PracticalAssessment::class);
    }
}
