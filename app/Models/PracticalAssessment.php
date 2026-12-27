<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticalAssessment extends Model
{
    protected $fillable = [
        'course_id', 'batch_id', 'user_id', 'instructor_id', 'title',
        'criteria_scores', 'total_marks', 'max_marks', 'completion_status', 'trainer_feedback', 'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'criteria_scores' => 'array',
            'total_marks' => 'decimal:2',
            'max_marks' => 'decimal:2',
            'assessed_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}
