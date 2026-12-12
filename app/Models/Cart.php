<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = ['user_id', 'session_id', 'course_id', 'course_variant_id', 'batch_id', 'quantity'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CourseVariant::class, 'course_variant_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function unitPrice(): float
    {
        if ($this->variant) {
            return $this->variant->effectivePrice();
        }
        return $this->course->effectivePrice();
    }
}
