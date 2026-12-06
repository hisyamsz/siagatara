<?php

namespace App\Services;

use App\Enums\EarthquakeSource;
use App\Enums\ExternalFetchStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\WeatherAlert;
use App\Support\ExternalHttpClient;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Throwable;

class BmkgSyncService
{
    private const AUTOGEMPA_URL = 'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json';

    private const GEMPATERKINI_URL = 'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json';

    private const GEMPADIRASAKAN_URL = 'https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json';

    private const NOWCAST_URL = 'https://www.bmkg.go.id/alerts/nowcast/id';

    private const WEATHER_URL = 'https://api.bmkg.go.id/publik/prakiraan-cuaca';

    private const LAZY_SUCCESS_TTL_MINUTES = 10;

    private const LAZY_FAILURE_COOLDOWN_MINUTES = 2;

    private const WEATHER_FRESH_TTL_SECONDS = 7200;

    private const WEATHER_STALE_TTL_SECONDS = 2592000;

    /**
     * Map BMKG RSS short province names to canonical wilayah.id province names.
     *
     * @var array<string, string>
     */
    private const PROVINCE_ALIASES = [
        'jakarta' => 'DKI Jakarta',
        'dki jakarta' => 'DKI Jakarta',
        'yogyakarta' => 'Daerah Istimewa Yogyakarta',
        'di yogyakarta' => 'Daerah Istimewa Yogyakarta',
        'diy' => 'Daerah Istimewa Yogyakarta',
        'bangka belitung' => 'Kepulauan Bangka Belitung',
        'kep. bangka belitung' => 'Kepulauan Bangka Belitung',
        'kep. riau' => 'Kepulauan Riau',
        'nanggroe aceh darussalam' => 'Aceh',
        'nad' => 'Aceh',
    ];

    public function __construct(
        private readonly WeatherForecastService $weatherForecastService
    ) {}

    public function ensureFreshEarthquakes(): void
    {
        $this->ensureFresh(
            SyncSource::BmkgGempa,
            fn () => $this->syncEarthquakes(SyncTrigger::System)
        );
    }

    public function ensureFreshWeatherAlerts(): void
    {
        $this->ensureFresh(
            SyncSource::BmkgNowcast,
            fn () => $this->syncWeatherAlerts(SyncTrigger::System)
        );
    }

    /**
     * @return array{earthquakes: SyncLog, nowcast: SyncLog}
     */
    public function syncAll(SyncTrigger $triggeredBy = SyncTrigger::Admin): array
    {
        return [
            'earthquakes' => $this->syncEarthquakes($triggeredBy),
            'nowcast' => $this->syncWeatherAlerts($triggeredBy),
        ];
    }

    public function syncEarthquakes(SyncTrigger $triggeredBy = SyncTrigger::System): SyncLog
    {
        $startedAt = hrtime(true);
        $feeds = [
            ['url' => self::GEMPATERKINI_URL, 'source' => EarthquakeSource::Terkini, 'single' => false],
            ['url' => self::GEMPADIRASAKAN_URL, 'source' => EarthquakeSource::Dirasakan, 'single' => false],
            ['url' => self::AUTOGEMPA_URL, 'source' => EarthquakeSource::Auto, 'single' => true],
        ];

        $totalSynced = 0;
        $errors = [];
        $lastErrorHttpStatus = null;

        foreach ($feeds as $feed) {
            $result = $this->fetchAndStoreEarthquakeFeed($feed['url'], $feed['source'], $feed['single']);
            $totalSynced += $result['count'];

            if ($result['error'] !== null) {
                $errors[] = $result['error'];
                $lastErrorHttpStatus = $result['http_status'] ?? $lastErrorHttpStatus;
            }
        }

        $isSuccess = $errors === [];

        return $this->recordLog(
            SyncSource::BmkgGempa,
            $triggeredBy,
            $isSuccess ? SyncStatus::Success : SyncStatus::Failed,
            $totalSynced,
            $isSuccess ? 200 : $lastErrorHttpStatus,
            $startedAt,
            $isSuccess ? null : implode(' | ', $errors)
        );
    }

    public function syncWeatherAlerts(SyncTrigger $triggeredBy = SyncTrigger::System): SyncLog
    {
        $startedAt = hrtime(true);
        $httpStatus = null;

        try {
            $response = $this->bmkgRequest(self::NOWCAST_URL);
            $httpStatus = $response->status();

            if (! $response->successful()) {
                return $this->recordLog(
                    SyncSource::BmkgNowcast,
                    $triggeredBy,
                    SyncStatus::Failed,
                    0,
                    $httpStatus,
                    $startedAt,
                    "BMKG Nowcast mengembalikan HTTP {$httpStatus}."
                );
            }

            $items = $this->parseNowcastXml($response->body());
            if ($items === null) {
                return $this->recordLog(
                    SyncSource::BmkgNowcast,
                    $triggeredBy,
                    SyncStatus::Failed,
                    0,
                    $httpStatus,
                    $startedAt,
                    'Gagal mem-parsing XML RSS Nowcast BMKG.'
                );
            }

            $this->persistWeatherAlerts($items);

            return $this->recordLog(
                SyncSource::BmkgNowcast,
                $triggeredBy,
                SyncStatus::Success,
                count($items),
                $httpStatus,
                $startedAt,
                null
            );
        } catch (Throwable $exception) {
            return $this->recordLog(
                SyncSource::BmkgNowcast,
                $triggeredBy,
                SyncStatus::Failed,
                0,
                $httpStatus,
                $startedAt,
                $exception->getMessage()
            );
        }
    }

    /**
     * @return array{status: ExternalFetchStatus, data: array<string, mixed>|null}
     */
    public function syncWeatherForecast(
        string $adm4,
        SyncTrigger $triggeredBy = SyncTrigger::System,
        bool $force = false
    ): array {
        $freshKey = "weather:fresh:{$adm4}";
        $staleKey = "weather:stale:{$adm4}";

        if (! $force) {
            $cached = $this->getCachedForecast($freshKey);
            if ($cached !== null) {
                return ['status' => ExternalFetchStatus::Ok, 'data' => $cached];
            }
        }

        // Guard expired/uncached adm4 fetches with a short lock to prevent thundering-herd calls to BMKG.
        $lock = Cache::lock("sync:lock:bmkg_cuaca:{$adm4}", 15);

        if (! $lock->get()) {
            $stale = $this->staleWeatherFallback($staleKey);
            if ($stale['status'] === ExternalFetchStatus::Stale) {
                return $stale;
            }

            return $this->fetchAndCacheWeatherForecast($adm4, $triggeredBy, $freshKey, $staleKey);
        }

        try {
            if (! $force) {
                $cached = $this->getCachedForecast($freshKey);
                if ($cached !== null) {
                    return ['status' => ExternalFetchStatus::Ok, 'data' => $cached];
                }
            }

            return $this->fetchAndCacheWeatherForecast($adm4, $triggeredBy, $freshKey, $staleKey);
        } finally {
            $lock->release();
        }
    }

    public function latestSuccessfulSyncAt(SyncSource $source): ?Carbon
    {
        $log = SyncLog::where('source', $source->value)
            ->where('status', SyncStatus::Success->value)
            ->latest('created_at')
            ->first();

        return $log?->created_at?->setTimezone(config('app.timezone'));
    }

    /**
     * Read cached weather payload without issuing any upstream BMKG HTTP request.
     *
     * @return array<string, mixed>|null
     */
    public function getWarmWeatherForecast(string $adm4): ?array
    {
        $fresh = $this->getCachedForecast("weather:fresh:{$adm4}");

        if ($fresh !== null) {
            return $this->weatherForecastService->withDynamicCurrentSlot($fresh, false);
        }

        $stale = $this->getCachedForecast("weather:stale:{$adm4}");

        if ($stale !== null) {
            return $this->weatherForecastService->withDynamicCurrentSlot($stale, true);
        }

        return null;
    }

    private function ensureFresh(SyncSource $source, callable $syncCallback): void
    {
        if (! $this->shouldRunLazySync($source)) {
            return;
        }

        // Non-blocking lock prevents thundering herd while concurrent requests serve cached MySQL rows.
        $lock = Cache::lock("sync:lock:{$source->value}", 30);

        if ($lock->get()) {
            try {
                if ($this->shouldRunLazySync($source)) {
                    $syncCallback();
                }
            } finally {
                $lock->release();
            }
        }
    }

    private function shouldRunLazySync(SyncSource $source): bool
    {
        $latest = SyncLog::where('source', $source->value)
            ->latest('created_at')
            ->first();

        if (! $latest) {
            return true;
        }

        if ($latest->status === SyncStatus::Success) {
            return $latest->created_at->lt(now()->subMinutes(self::LAZY_SUCCESS_TTL_MINUTES));
        }

        return $latest->created_at->lt(now()->subMinutes(self::LAZY_FAILURE_COOLDOWN_MINUTES));
    }

    /**
     * @return array{count: int, http_status: int|null, error: string|null}
     */
    private function fetchAndStoreEarthquakeFeed(string $url, EarthquakeSource $sourceType, bool $isSingle): array
    {
        try {
            $response = $this->bmkgRequest($url);
            if (! $response->successful()) {
                return ['count' => 0, 'http_status' => $response->status(), 'error' => "{$sourceType->value}: HTTP {$response->status()}"];
            }

            $rawEarthquakes = data_get($response->json(), 'Infogempa.gempa');
            if (! is_array($rawEarthquakes)) {
                return ['count' => 0, 'http_status' => $response->status(), 'error' => "{$sourceType->value}: Format JSON BMKG tidak valid"];
            }

            $items = $isSingle ? [$rawEarthquakes] : $rawEarthquakes;
            $syncedAt = now();
            $count = 0;

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                if ($this->upsertEarthquake($item, $sourceType, $syncedAt)) {
                    $count++;
                }
            }

            return ['count' => $count, 'http_status' => $response->status(), 'error' => null];
        } catch (Throwable $exception) {
            return ['count' => 0, 'http_status' => null, 'error' => "{$sourceType->value}: {$exception->getMessage()}"];
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function upsertEarthquake(array $item, EarthquakeSource $sourceType, Carbon $syncedAt): bool
    {
        $parsed = $this->parseEarthquakeItem($item);
        if ($parsed === null) {
            return false;
        }

        $existing = Earthquake::where('event_hash', $parsed['event_hash'])->first();

        // Preserve historical autogempa ownership per ADR-0001 when overlapping feeds re-sync.
        $resolvedSourceType = $existing?->source_type === EarthquakeSource::Auto
            ? EarthquakeSource::Auto
            : $sourceType;

        Earthquake::updateOrCreate(
            ['event_hash' => $parsed['event_hash']],
            [
                'occurred_at' => $parsed['occurred_at'],
                'magnitude' => $parsed['magnitude'],
                'depth_km' => $parsed['depth_km'],
                'latitude' => $parsed['latitude'],
                'longitude' => $parsed['longitude'],
                'region' => $parsed['region'],
                'potential' => $parsed['potential'] ?? $existing?->potential,
                'felt_mmi' => $parsed['felt_mmi'] ?? $existing?->felt_mmi,
                'source_type' => $resolvedSourceType,
                'synced_at' => $syncedAt,
            ]
        );

        return true;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function parseEarthquakeItem(array $item): ?array
    {
        $dateTimeRaw = (string) ($item['DateTime'] ?? '');
        $coordinatesRaw = (string) ($item['Coordinates'] ?? '');

        if ($dateTimeRaw === '' || ! str_contains($coordinatesRaw, ',')) {
            return null;
        }

        [$latitudeString, $longitudeString] = array_map('trim', explode(',', $coordinatesRaw, 2));
        $latitude = (float) $latitudeString;
        $longitude = (float) $longitudeString;
        $utcOccurredAt = Carbon::parse($dateTimeRaw)->utc();

        return [
            'event_hash' => hash('sha256', sprintf(
                '%s|%s|%s',
                $utcOccurredAt->toIso8601String(),
                number_format($latitude, 4, '.', ''),
                number_format($longitude, 4, '.', '')
            )),
            'occurred_at' => $utcOccurredAt->copy()->setTimezone(config('app.timezone')),
            'magnitude' => (float) ($item['Magnitude'] ?? 0),
            'depth_km' => (int) preg_replace('/\D+/', '', (string) ($item['Kedalaman'] ?? '0')),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'region' => trim((string) ($item['Wilayah'] ?? '')),
            'potential' => $this->nullableTrimmed($item['Potensi'] ?? null),
            'felt_mmi' => $this->nullableTrimmed($item['Dirasakan'] ?? null),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function persistWeatherAlerts(array $items): void
    {
        $syncedAt = now();
        $activeHashes = [];

        foreach ($items as $item) {
            $activeHashes[] = $item['alert_hash'];

            WeatherAlert::updateOrCreate(
                ['alert_hash' => $item['alert_hash']],
                [
                    'title' => $item['title'],
                    'province' => $item['province'],
                    'description' => $item['description'],
                    'source_url' => $item['source_url'],
                    'published_at' => $item['published_at'],
                    'is_active' => true,
                    'synced_at' => $syncedAt,
                ]
            );
        }

        // Valid HTTP 200 RSS feed owns active status; absent alerts are deactivated.
        $deactivationQuery = WeatherAlert::where('is_active', true);
        if ($activeHashes !== []) {
            $deactivationQuery->whereNotIn('alert_hash', $activeHashes);
        }
        $deactivationQuery->update(['is_active' => false]);
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function parseNowcastXml(string $body): ?array
    {
        $previousErrorSetting = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        if ($xml === false || ! isset($xml->channel)) {
            return null;
        }

        $items = [];

        foreach ($xml->channel->item as $item) {
            $title = trim((string) $item->title);
            $link = trim((string) $item->link);
            $guid = trim((string) $item->guid);

            if ($title === '' || ($guid === '' && $link === '')) {
                continue;
            }

            $pubDate = trim((string) $item->pubDate);

            $items[] = [
                'alert_hash' => hash('sha256', $guid !== '' ? $guid : $link),
                'title' => $title,
                'province' => $this->extractAndNormalizeProvince($title),
                'description' => trim((string) $item->description),
                'source_url' => $link,
                'published_at' => $pubDate !== ''
                    ? Carbon::parse($pubDate)->setTimezone(config('app.timezone'))
                    : now(),
            ];
        }

        return $items;
    }

    private function extractAndNormalizeProvince(string $title): string
    {
        $rawProvince = $title;

        if (preg_match('/\s+di\s+(.+)$/iu', $title, $matches) === 1) {
            $rawProvince = trim($matches[1]);
        }

        $lookup = mb_strtolower($rawProvince);

        return self::PROVINCE_ALIASES[$lookup] ?? $rawProvince;
    }

    /**
     * @return array{status: ExternalFetchStatus, data: array<string, mixed>|null}
     */
    private function fetchAndCacheWeatherForecast(
        string $adm4,
        SyncTrigger $triggeredBy,
        string $freshKey,
        string $staleKey
    ): array {
        $startedAt = hrtime(true);
        $httpStatus = null;

        try {
            $response = $this->bmkgRequest(self::WEATHER_URL, ['adm4' => $adm4]);
            $httpStatus = $response->status();

            if ($httpStatus === 404) {
                $this->recordLog(SyncSource::BmkgCuaca, $triggeredBy, SyncStatus::Failed, 0, 404, $startedAt, "Kode wilayah adm4 {$adm4} tidak ditemukan di BMKG.");

                return ['status' => ExternalFetchStatus::NotFound, 'data' => null];
            }

            if (! $response->successful()) {
                $this->recordLog(SyncSource::BmkgCuaca, $triggeredBy, SyncStatus::Failed, 0, $httpStatus, $startedAt, "BMKG Cuaca mengembalikan HTTP {$httpStatus}.");

                return $this->staleWeatherFallback($staleKey);
            }

            $normalized = $this->weatherForecastService->normalize($response->json());
            if ($normalized === null) {
                $this->recordLog(SyncSource::BmkgCuaca, $triggeredBy, SyncStatus::Failed, 0, $httpStatus, $startedAt, "Data prakiraan cuaca BMKG kosong untuk adm4 {$adm4}.");

                return ['status' => ExternalFetchStatus::NotFound, 'data' => null];
            }

            Cache::put($freshKey, $normalized, self::WEATHER_FRESH_TTL_SECONDS);
            Cache::put($staleKey, $normalized, self::WEATHER_STALE_TTL_SECONDS);

            $this->recordLog(SyncSource::BmkgCuaca, $triggeredBy, SyncStatus::Success, 1, $httpStatus, $startedAt, null);

            return ['status' => ExternalFetchStatus::Ok, 'data' => $normalized];
        } catch (Throwable $exception) {
            $this->recordLog(SyncSource::BmkgCuaca, $triggeredBy, SyncStatus::Failed, 0, $httpStatus, $startedAt, $exception->getMessage());

            return $this->staleWeatherFallback($staleKey);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getCachedForecast(string $freshKey): ?array
    {
        $cached = Cache::get($freshKey);

        return is_array($cached)
            ? $this->weatherForecastService->withDynamicCurrentSlot($cached, false)
            : null;
    }

    /**
     * @return array{status: ExternalFetchStatus, data: array<string, mixed>|null}
     */
    private function staleWeatherFallback(string $staleKey): array
    {
        $stale = Cache::get($staleKey);

        if (is_array($stale)) {
            return [
                'status' => ExternalFetchStatus::Stale,
                'data' => $this->weatherForecastService->withDynamicCurrentSlot($stale, true),
            ];
        }

        return ['status' => ExternalFetchStatus::Unavailable, 'data' => null];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function bmkgRequest(string $url, array $query = []): Response
    {
        $client = ExternalHttpClient::make()->accept('*/*');

        return $query === [] ? $client->get($url) : $client->get($url, $query);
    }

    private function recordLog(
        SyncSource $source,
        SyncTrigger $triggeredBy,
        SyncStatus $status,
        int $recordsSynced,
        ?int $httpStatus,
        int $startedAt,
        ?string $errorMessage
    ): SyncLog {
        return SyncLog::create([
            'source' => $source,
            'triggered_by' => $triggeredBy,
            'status' => $status,
            'records_synced' => $recordsSynced,
            'http_status' => $httpStatus,
            'duration_ms' => $this->elapsedMs($startedAt),
            'error_message' => $errorMessage,
            'created_at' => now(),
        ]);
    }

    private function elapsedMs(int $startedAt): int
    {
        return (int) max(1, round((hrtime(true) - $startedAt) / 1_000_000));
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' && $trimmed !== '-' ? $trimmed : null;
    }
}
