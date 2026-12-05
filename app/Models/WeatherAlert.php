<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeatherAlert extends Model
{
    protected $fillable = [
        'alert_hash',
        'title',
        'province',
        'description',
        'source_url',
        'published_at',
        'is_active',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function citizenReports(): HasMany
    {
        return $this->hasMany(CitizenReport::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForProvince(Builder $query, string $province): Builder
    {
        return $query->where('province', 'like', '%'.trim($province).'%');
    }
}
