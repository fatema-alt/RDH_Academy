<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseVariant extends Model
{
    protected $fillable = [
        'course_id', 'name', 'attribute_values', 'description', 'price', 'sale_price', 'access_duration_days', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'attribute_values' => 'array',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function effectivePrice(): float
    {
        if ($this->sale_price !== null && (float) $this->sale_price > 0) {
            return (float) $this->sale_price;
        }
        return (float) $this->price;
    }
}
