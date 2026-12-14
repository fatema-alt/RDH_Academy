<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = [
        'title', 'slug', 'category_id', 'course_type_id', 'instructor_id',
        'thumbnail', 'gallery', 'short_description', 'description',
        'learning_outcomes', 'target_audience', 'faqs', 'attributes', 'duration', 'level',
        'delivery_format', 'regular_price', 'sale_price', 'scheduled_price',
        'scheduled_price_at', 'access_duration_days', 'is_featured', 'status',
        'meta_title', 'meta_description', 'drive_link_title', 'drive_link', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'learning_outcomes' => 'array',
            'target_audience' => 'array',
            'faqs' => 'array',
            'attributes' => 'array',
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'scheduled_price' => 'decimal:2',
            'scheduled_price_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function courseType(): BelongsTo
    {
        return $this->belongsTo(CourseType::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(CourseVariant::class)->orderBy('sort_order');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('sort_order');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function effectivePrice(): float
    {
        if ($this->scheduled_price !== null && $this->scheduled_price_at !== null && $this->scheduled_price_at->isPast()) {
            return (float) $this->scheduled_price;
        }
        if ($this->sale_price !== null && (float) $this->sale_price > 0) {
            return (float) $this->sale_price;
        }
        return (float) $this->regular_price;
    }

    public function hasDiscount(): bool
    {
        return $this->effectivePrice() < (float) $this->regular_price;
    }

    public function discountPercent(): int
    {
        if (!$this->hasDiscount() || (float) $this->regular_price <= 0) {
            return 0;
        }
        return (int) round((1 - ($this->effectivePrice() / (float) $this->regular_price)) * 100);
    }

    public function hasPriceRange(): bool
    {
        $prices = $this->variants->where('is_active', true)->map(fn ($v) => $v->effectivePrice());
        return $prices->count() > 1 && $prices->min() < $prices->max();
    }

    public function priceRangeLabel(string $currency = '৳'): string
    {
        $prices = $this->variants->where('is_active', true)->map(fn ($v) => $v->effectivePrice());
        if ($prices->isNotEmpty()) {
            $min = $prices->min();
            $max = $prices->max();
            if ($min < $max) {
                return $currency . number_format($min) . ' – ' . $currency . number_format($max);
            }
            return $min > 0 ? $currency . number_format($min) : 'Free';
        }

        $price = $this->effectivePrice();
        return $price > 0 ? $currency . number_format($price) : 'Free';
    }
}
