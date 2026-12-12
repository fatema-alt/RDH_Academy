<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = Cache::remember('rdh_settings_all', 300, fn () => self::pluck('value', 'key')->toArray());
        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, ?string $value, string $group = 'general'): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget('rdh_settings_all');
    }
}
