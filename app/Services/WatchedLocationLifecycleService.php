<?php

namespace App\Services;

use App\Enums\ExternalFetchStatus;
use App\Enums\SyncTrigger;
use App\Models\PopularLocation;
use App\Models\User;
use App\Models\WatchedLocation;
use App\Support\RegionNormalizer;
use Illuminate\Validation\ValidationException;

class WatchedLocationLifecycleService
{
    public function __construct(
        private readonly BmkgSyncService $bmkgSyncService,
    ) {}

    /**
     * Validate quota and duplicate constraints for adding a watched location.
     *
     * @return array<string, string>
     */
    public function getCreationConstraintErrors(User $user, string $adm4Code): array
    {
        $errors = [];
        $adm4 = trim($adm4Code);

        if ($user->watchedLocations()->count() >= WatchedLocationMonitorService::MAX_QUOTA_PER_USER) {
            $errors['quota'] = 'Kuota maksimal 5 wilayah pantauan per akun telah tercapai. Hapus salah satu wilayah terlebih dahulu.';
        }

        if ($adm4 !== '' && $user->watchedLocations()->where('adm4_code', $adm4)->exists()) {
            $errors['adm4_code'] = 'Desa atau kelurahan ini sudah ada dalam daftar wilayah pantauan Anda.';
        }

        return $errors;
    }

    /**
     * Resolve pre-fill metadata for ?adm4= from PopularLocation or warm weather cache.
     *
     * @return array{label: string, province: string, regency: string, district: string, village: string}|null
     */
    public function resolvePrefillLocation(string $adm4): ?array
    {
        $adm4 = trim($adm4);
        if ($adm4 === '') {
            return null;
        }

        $popular = PopularLocation::query()->where('adm4_code', $adm4)->first();
        if ($popular !== null) {
            return [
                'label' => $popular->label,
                'province' => $popular->province,
                'regency' => $popular->regency,
                'district' => $popular->district,
                'village' => $popular->village,
            ];
        }

        $warm = $this->bmkgSyncService->getWarmWeatherForecast($adm4);
        $meta = is_array($warm) ? ($warm['location'] ?? null) : null;

        if (! is_array($meta) || empty($meta['village'])) {
            return null;
        }

        return [
            'label' => (string) $meta['village'],
            'province' => (string) ($meta['province'] ?? ''),
            'regency' => (string) ($meta['regency'] ?? ''),
            'district' => (string) ($meta['district'] ?? ''),
            'village' => (string) ($meta['village'] ?? ''),
        ];
    }

    /**
     * Create a watched location for the user with BMKG weather & coordinate auto-population.
     *
     * @param  array{
     *     label: string,
     *     adm4_code: string,
     *     province?: ?string,
     *     regency?: ?string,
     *     district?: ?string,
     *     village?: ?string
     * }  $validated
     */
    public function createForUser(User $user, array $validated): WatchedLocation
    {
        $adm4 = trim($validated['adm4_code']);
        $constraintErrors = $this->getCreationConstraintErrors($user, $adm4);

        if ($constraintErrors !== []) {
            throw ValidationException::withMessages($constraintErrors);
        }

        $popular = PopularLocation::query()->where('adm4_code', $adm4)->first();
        $fetch = $this->bmkgSyncService->syncWeatherForecast($adm4, SyncTrigger::User, false);
        $attributes = $this->buildLocationAttributes($user, $adm4, $validated, $fetch, $popular);

        return WatchedLocation::query()->create($attributes);
    }

    /**
     * Force-refresh BMKG weather for a watched location and backfill missing coordinates.
     *
     * @return array{synced: bool, message: string}
     */
    public function syncLocation(WatchedLocation $location, SyncTrigger $triggeredBy = SyncTrigger::User): array
    {
        $fetch = $this->bmkgSyncService->syncWeatherForecast($location->adm4_code, $triggeredBy, true);
        $weatherData = $fetch['data'] ?? null;

        if ($fetch['status'] !== ExternalFetchStatus::Ok || ! is_array($weatherData)) {
            return [
                'synced' => false,
                'message' => "BMKG sedang tidak merespons. Data tersimpan untuk \"{$location->label}\" tetap dipertahankan.",
            ];
        }

        $locationMeta = $weatherData['location'] ?? [];
        $popular = PopularLocation::query()->where('adm4_code', $location->adm4_code)->first();

        if ($location->latitude === null) {
            $location->latitude = $this->resolveCoordinate($locationMeta['latitude'] ?? null, $popular?->latitude);
        }

        if ($location->longitude === null) {
            $location->longitude = $this->resolveCoordinate($locationMeta['longitude'] ?? null, $popular?->longitude);
        }

        $location->weather_cache_json = $weatherData;
        $location->weather_synced_at = now();
        $location->save();

        return [
            'synced' => true,
            'message' => "Cuaca untuk \"{$location->label}\" berhasil disinkronkan dari BMKG.",
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $fetch
     * @return array<string, mixed>
     */
    private function buildLocationAttributes(
        User $user,
        string $adm4,
        array $validated,
        array $fetch,
        ?PopularLocation $popular
    ): array {
        $weatherData = $fetch['data'] ?? null;
        $hasLiveWeather = ($fetch['status'] ?? null) === ExternalFetchStatus::Ok && is_array($weatherData);
        $locationMeta = is_array($weatherData) ? ($weatherData['location'] ?? []) : [];

        $regions = [
            'province' => RegionNormalizer::normalizeProvince(
                $this->firstNonEmpty($locationMeta['province'] ?? null, $popular?->province, $validated['province'] ?? null)
            ),
            'regency' => $this->firstNonEmpty($locationMeta['regency'] ?? null, $popular?->regency, $validated['regency'] ?? null),
            'district' => $this->firstNonEmpty($locationMeta['district'] ?? null, $popular?->district, $validated['district'] ?? null),
            'village' => $this->firstNonEmpty($locationMeta['village'] ?? null, $popular?->village, $validated['village'] ?? null),
        ];

        $this->ensureResolvedRegionNames($regions);

        return [
            'user_id' => $user->id,
            'label' => trim((string) $validated['label']),
            'adm4_code' => $adm4,
            ...$regions,
            'latitude' => $this->resolveCoordinate($locationMeta['latitude'] ?? null, $popular?->latitude),
            'longitude' => $this->resolveCoordinate($locationMeta['longitude'] ?? null, $popular?->longitude),
            'weather_cache_json' => $hasLiveWeather ? $weatherData : null,
            'weather_synced_at' => $hasLiveWeather ? now() : null,
        ];
    }

    private function ensureResolvedRegionNames(array $regions): void
    {
        $labels = [
            'province' => 'Provinsi',
            'regency' => 'Kabupaten/kota',
            'district' => 'Kecamatan',
            'village' => 'Kelurahan/desa',
        ];

        $missing = [];
        foreach ($labels as $field => $label) {
            if (($regions[$field] ?? '') === '') {
                $lowerLabel = mb_strtolower($label);
                $missing[$field] = "{$label} tidak dapat diselesaikan otomatis dari BMKG. Lengkapi nama {$lowerLabel} atau coba lagi nanti.";
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages($missing);
        }
    }

    private function firstNonEmpty(?string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            $trimmed = trim((string) $candidate);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return '';
    }

    private function resolveCoordinate(mixed $primary, ?float $fallback): ?float
    {
        if (is_numeric($primary)) {
            return (float) $primary;
        }

        return $fallback;
    }
}
