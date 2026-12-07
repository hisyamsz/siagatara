<?php

namespace App\Http\Resources;

use App\Models\WatchedLocation;
use App\Models\WeatherAlert;
use App\Support\RegionNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     location: WatchedLocation,
 *     weather: array<string, mixed>|null,
 *     proximity: array{distance_km: float|null, is_near_epicenter: bool},
 *     nowcast: array{is_alert: bool, scope_label: string|null, alert: WeatherAlert|null, canonical_province: string}
 * } $resource
 */
class WatchedLocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var WatchedLocation $location */
        $location = $this->resource['location'];
        $weather = $this->resource['weather'] ?? null;
        $proximity = $this->resource['proximity'] ?? [];
        $nowcast = $this->resource['nowcast'] ?? [];
        $alert = $nowcast['alert'] ?? null;

        return [
            'id' => $location->id,
            'label' => $location->label,
            'adm4_code' => $location->adm4_code,
            'province' => RegionNormalizer::normalizeProvince((string) $location->province),
            'regency' => $location->regency,
            'district' => $location->district,
            'village' => $location->village,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'weather' => is_array($weather) ? [
                'current' => $weather['current'] ?? null,
                'synced_at' => $weather['synced_at'] ?? null,
                'is_stale' => (bool) ($weather['is_stale'] ?? false),
            ] : null,
            'proximity' => [
                'distance_km' => $proximity['distance_km'] ?? null,
                'is_near_epicenter' => (bool) ($proximity['is_near_epicenter'] ?? false),
            ],
            'nowcast' => [
                'is_alert' => (bool) ($nowcast['is_alert'] ?? false),
                'scope_label' => $nowcast['scope_label'] ?? null,
                'alert' => $alert instanceof WeatherAlert ? new WeatherAlertResource($alert) : null,
            ],
            'weather_synced_at' => $location->weather_synced_at?->setTimezone(config('app.timezone'))->toIso8601String(),
            'created_at' => $location->created_at?->setTimezone(config('app.timezone'))->toIso8601String(),
        ];
    }
}
