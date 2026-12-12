<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $fillable = [
        'course_id', 'name', 'start_date', 'end_date', 'seat_limit', 'venue', 'meeting_link', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(BatchSchedule::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(BatchStudent::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function availableSeats(): int
    {
        $occupied = $this->students()->where('status', 'active')->count();
        return max(0, $this->seat_limit - $occupied);
    }
}
