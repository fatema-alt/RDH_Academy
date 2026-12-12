<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    protected $fillable = [
        'user_id', 'course_id', 'course_variant_id', 'order_id', 'batch_id',
        'status', 'enrolled_at', 'expires_at', 'completed_at', 'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CourseVariant::class, 'course_variant_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function isAccessible(): bool
    {
        if (!in_array($this->status, ['active', 'completed'], true)) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->order && in_array($this->order->status, ['refunded', 'cancelled', 'failed'], true)) {
            return false;
        }
        return true;
    }

    public function completionPercentage(): int
    {
        $totalLessons = $this->course->lessons()->where('is_active', true)->count();
        if ($totalLessons === 0) {
            return 0;
        }
        $completedLessons = LessonProgress::where('user_id', $this->user_id)
            ->where('course_id', $this->course_id)
            ->where('is_completed', true)
            ->count();

        return (int) min(100, round(($completedLessons / $totalLessons) * 100));
    }
}
