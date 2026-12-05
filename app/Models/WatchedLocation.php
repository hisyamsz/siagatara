<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchedLocation extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'adm4_code',
        'province',
        'regency',
        'district',
        'village',
        'latitude',
        'longitude',
        'weather_cache_json',
        'weather_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'weather_cache_json' => 'array',
            'weather_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
