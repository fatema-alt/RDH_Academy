<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingRoom extends Model
{
    protected $fillable = ['name', 'code', 'capacity', 'location', 'status', 'notes'];

    public function materials(): HasMany
    {
        return $this->hasMany(TrainingMaterial::class);
    }
}
