<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonResource extends Model
{
    protected $fillable = ['lesson_id', 'title', 'file_path', 'file_type', 'file_size', 'is_watermarkable', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_watermarkable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
