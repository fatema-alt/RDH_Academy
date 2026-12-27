<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingCampaign extends Model
{
    protected $fillable = [
        'name', 'objective', 'source', 'landing_url', 'budget', 'spent',
        'starts_at', 'ends_at', 'status', 'conversions_count',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'spent' => 'decimal:2',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }
}
