<?php

namespace App\Services;

use App\Enums\EarthquakeSource;
use App\Models\Earthquake;
use App\Models\WatchedLocation;
use App\Models\WeatherAlert;
use App\Support\RegionNormalizer;
use Illuminate\Support\Collection;

class WatchedLocationMonitorService
{
    public const MAX_QUOTA_PER_USER = 5;

    public function __construct(
        private readonly HaversineService $haversineService,
        private readonly WeatherForecastService $weatherForecastService,
        private readonly BmkgSyncService $bmkgSyncService,
    ) {}

    public function resolveLatestEarthquake(): ?Earthquake
    {
        return Earthquake::query()
            ->orderByDesc('occurred_at')
            ->orderByRaw('CASE WHEN source_type = ? THEN 0 ELSE 1 END', [EarthquakeSource::Auto->value])
            ->first();
    }

    /**
     * Enrich a collection of watched locations with proximity, nowcast alerts, and cached weather.
     *
     * @param  Collection<int, WatchedLocation>  $locations
     * @return array{
     *     latest_earthquake: ?Earthquake,
     *     items: list<array<string, mixed>>,
     *     near_epicenter_count: int,
     *     nowcast_alert_count: int
     * }
     */
    public function buildMonitoringCollection(Collection $locations, ?Earthquake $latestEarthquake = null): array
    {
        $latestEarthquake ??= $this->resolveLatestEarthquake();
        $activeAlerts = WeatherAlert::query()
            ->active()
            ->orderByDesc('published_at')
            ->get();

        $items = [];
        $nearEpicenterCount = 0;
        $nowcastAlertCount = 0;

        foreach ($locations as $location) {
            $item = $this->enrichLocation($location, $latestEarthquake, $activeAlerts);
            $items[] = $item;

            if ($item['proximity']['is_near_epicenter']) {
                $nearEpicenterCount++;
            }

            if ($item['nowcast']['is_alert']) {
                $nowcastAlertCount++;
            }
        }

        return [
            'latest_earthquake' => $latestEarthquake,
            'items' => $items,
            'near_epicenter_count' => $nearEpicenterCount,
            'nowcast_alert_count' => $nowcastAlertCount,
        ];
    }

    /**
     * @param  Collection<int, WeatherAlert>  $activeAlerts
     * @return array<string, mixed>
     */
    public function enrichLocation(
        WatchedLocation $location,
        ?Earthquake $latestEarthquake,
        Collection $activeAlerts
    ): array {
        return [
            'location' => $location,
            'weather' => $this->resolveWeatherSummary($location),
            'proximity' => $this->resolveProximity($location, $latestEarthquake),
            'nowcast' => $this->matchNowcastAlerts($location, $activeAlerts),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveWeatherSummary(WatchedLocation $location): ?array
    {
        if (is_array($location->weather_cache_json) && $location->weather_cache_json !== []) {
            return $this->weatherForecastService->withDynamicCurrentSlot($location->weather_cache_json, false);
        }

        return $this->bmkgSyncService->getWarmWeatherForecast($location->adm4_code);
    }

    /**
     * @return array{distance_km: ?float, is_near_epicenter: bool}
     */
    private function resolveProximity(WatchedLocation $location, ?Earthquake $latestEarthquake): array
    {
        if ($latestEarthquake === null || $location->latitude === null || $location->longitude === null) {
            return [
                'distance_km' => null,
                'is_near_epicenter' => false,
            ];
        }

        $distanceKm = $this->haversineService->calculateDistanceKm(
            $location->latitude,
            $location->longitude,
            $latestEarthquake->latitude,
            $latestEarthquake->longitude
        );

        return [
            'distance_km' => $distanceKm,
            'is_near_epicenter' => $this->haversineService->isNearEpicenter($distanceKm),
        ];
    }

    /**
     * Execute two-tier smart nowcast alert matching for a watched location.
     *
     * @param  Collection<int, WeatherAlert>  $activeAlerts
     * @return array{
     *     is_alert: bool,
     *     scope_label: ?string,
     *     alert: ?WeatherAlert,
     *     canonical_province: string
     * }
     */
    private function matchNowcastAlerts(WatchedLocation $location, Collection $activeAlerts): array
    {
        $canonicalProvince = RegionNormalizer::normalizeProvince($location->province);
        $provinceKey = RegionNormalizer::provinceKey($location->province);

        $provinceAlerts = $activeAlerts->filter(
            fn (WeatherAlert $alert): bool => RegionNormalizer::provinceKey($alert->province) === $provinceKey
        );

        if ($provinceAlerts->isEmpty()) {
            return $this->emptyNowcastResult($canonicalProvince);
        }

        $specificMatch = $this->findSpecificNowcastMatch($provinceAlerts, $location);

        if ($specificMatch !== null) {
            return $specificMatch + ['canonical_province' => $canonicalProvince];
        }

        $provinceWideAlert = $provinceAlerts->first(
            fn (WeatherAlert $alert): bool => ! RegionNormalizer::hasEnumeratedSubRegions((string) $alert->description)
        );

        if ($provinceWideAlert !== null) {
            return [
                'is_alert' => true,
                'scope_label' => 'Provinsi '.$canonicalProvince,
                'alert' => $provinceWideAlert,
                'canonical_province' => $canonicalProvince,
            ];
        }

        return $this->emptyNowcastResult($canonicalProvince);
    }

    /**
     * @param  Collection<int, WeatherAlert>  $provinceAlerts
     * @return array{is_alert: bool, scope_label: string, alert: WeatherAlert}|null
     */
    private function findSpecificNowcastMatch(Collection $provinceAlerts, WatchedLocation $location): ?array
    {
        foreach ($provinceAlerts as $alert) {
            $description = (string) $alert->description;

            if (RegionNormalizer::containsSubRegion($description, $location->district)) {
                return ['is_alert' => true, 'scope_label' => 'Kecamatan '.$location->district, 'alert' => $alert];
            }

            if (RegionNormalizer::containsSubRegion($description, $location->regency)) {
                return ['is_alert' => true, 'scope_label' => $location->regency, 'alert' => $alert];
            }
        }

        return null;
    }

    /**
     * @return array{
     *     is_alert: bool,
     *     scope_label: ?string,
     *     alert: ?WeatherAlert,
     *     canonical_province: string
     * }
     */
    private function emptyNowcastResult(string $canonicalProvince): array
    {
        return [
            'is_alert' => false,
            'scope_label' => null,
            'alert' => null,
            'canonical_province' => $canonicalProvince,
        ];
    }
}
