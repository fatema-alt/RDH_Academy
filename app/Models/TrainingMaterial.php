<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingMaterial extends Model
{
    protected $fillable = [
        'name', 'sku', 'category', 'quantity_total', 'quantity_available',
        'unit', 'training_room_id', 'status', 'notes',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(TrainingRoom::class, 'training_room_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(TrainingKitDistribution::class);
    }
}
