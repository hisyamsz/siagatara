<?php

namespace App\Models;

use App\Enums\EarthquakeSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Earthquake extends Model
{
    protected $fillable = [
        'event_hash',
        'occurred_at',
        'magnitude',
        'depth_km',
        'latitude',
        'longitude',
        'region',
        'potential',
        'felt_mmi',
        'source_type',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'magnitude' => 'float',
            'depth_km' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'source_type' => EarthquakeSource::class,
            'synced_at' => 'datetime',
        ];
    }

    public function citizenReports(): HasMany
    {
        return $this->hasMany(CitizenReport::class);
    }

    public function scopeFilter(
        Builder $query,
        ?float $minMagnitude = null,
        ?EarthquakeSource $sourceType = null,
        ?string $search = null
    ): Builder {
        if ($minMagnitude !== null) {
            $query->where('magnitude', '>=', $minMagnitude);
        }

        if ($sourceType !== null) {
            $this->applySourceTypeFilter($query, $sourceType);
        }

        if ($search !== null && trim($search) !== '') {
            $query->where('region', 'like', '%'.trim($search).'%');
        }

        return $query;
    }

    public function scopeLatestHighlight(Builder $query): Builder
    {
        return $query->where('source_type', EarthquakeSource::Auto->value)
            ->orderByDesc('occurred_at');
    }

    // Inclusive filtering per ADR-0001 ensures autogempa entries still appear in dirasakan and M >= 5.0 views.
    private function applySourceTypeFilter(Builder $query, EarthquakeSource $sourceType): void
    {
        if ($sourceType === EarthquakeSource::Dirasakan) {
            $query->where(fn (Builder $nested) => $nested
                ->where('source_type', EarthquakeSource::Dirasakan->value)
                ->orWhereNotNull('felt_mmi'));

            return;
        }

        if ($sourceType === EarthquakeSource::Terkini) {
            $query->where(fn (Builder $nested) => $nested
                ->where('source_type', EarthquakeSource::Terkini->value)
                ->orWhere(fn (Builder $auto) => $auto
                    ->where('source_type', EarthquakeSource::Auto->value)
                    ->where('magnitude', '>=', 5.0)));

            return;
        }

        $query->where('source_type', $sourceType->value);
    }
}
