<?php

use App\Enums\EarthquakeSource;
use App\Enums\ExternalFetchStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\WeatherAlert;
use App\Services\BmkgSyncService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('syncEarthquakes deduplicates overlapping feeds, ignores non-array items, and preserves historical autogempa ownership', function () {
    Http::fakeSequence('https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json')
        ->push([
            'Infogempa' => [
                'gempa' => [
                    'invalid-non-array-entry',
                    [
                        'DateTime' => '2026-12-03T11:32:10+00:00',
                        'Coordinates' => '-8.37,121.40',
                        'Magnitude' => '5.5',
                        'Kedalaman' => '10 km',
                        'Wilayah' => '35 km TimurLaut MBAY-NAGEKEO-NTT',
                        'Potensi' => 'Tidak berpotensi tsunami',
                    ],
                ],
            ],
        ])
        ->push(['Infogempa' => ['gempa' => []]]);

    Http::fakeSequence('https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json')
        ->push([
            'Infogempa' => [
                'gempa' => [
                    [
                        'DateTime' => '2026-12-05T11:50:26+00:00',
                        'Coordinates' => '-8.07,120.67',
                        'Magnitude' => '3.9',
                        'Kedalaman' => '3 km',
                        'Wilayah' => 'Pusat gempa berada di laut 65 km utara Ruteng-Manggarai',
                        'Dirasakan' => 'II Kab. Manggarai',
                    ],
                ],
            ],
        ])
        ->push([
            'Infogempa' => [
                'gempa' => [
                    [
                        'DateTime' => '2026-12-05T11:50:26+00:00',
                        'Coordinates' => '-8.07,120.67',
                        'Magnitude' => '4.0',
                        'Kedalaman' => '3 km',
                        'Wilayah' => 'Pusat gempa berada di laut 65 km utara Ruteng-Manggarai',
                        'Dirasakan' => 'II Kab. Manggarai',
                    ],
                ],
            ],
        ]);

    Http::fakeSequence('https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json')
        ->push([
            'Infogempa' => [
                'gempa' => [
                    'DateTime' => '2026-12-05T11:50:26+00:00',
                    'Coordinates' => '-8.07,120.67',
                    'Magnitude' => '4.0',
                    'Kedalaman' => '3 km',
                    'Wilayah' => 'Pusat gempa berada di laut 65 km utara Ruteng-Manggarai',
                    'Potensi' => 'Gempa ini dirasakan untuk diteruskan pada masyarakat',
                ],
            ],
        ])
        ->push([
            'Infogempa' => [
                'gempa' => [
                    'DateTime' => '2026-12-05T14:00:00+00:00',
                    'Coordinates' => '-7.10,107.60',
                    'Magnitude' => '4.8',
                    'Kedalaman' => '12 km',
                    'Wilayah' => 'Bandung Selatan',
                ],
            ],
        ]);

    $service = app(BmkgSyncService::class);
    $log = $service->syncEarthquakes(SyncTrigger::Artisan);

    expect($log->status)->toBe(SyncStatus::Success)
        ->and($log->records_synced)->toBe(3)
        ->and(Earthquake::count())->toBe(2);

    $firstAuto = Earthquake::latestHighlight()->first();
    expect($firstAuto)->not->toBeNull()
        ->and($firstAuto->source_type)->toBe(EarthquakeSource::Auto)
        ->and($firstAuto->magnitude)->toBe(4.0)
        ->and($firstAuto->felt_mmi)->toBe('II Kab. Manggarai')
        ->and($firstAuto->potential)->toBe('Gempa ini dirasakan untuk diteruskan pada masyarakat');

    // Second sync: newer autogempa arrives while the previous autogempa still appears in dirasakan.
    $service->syncEarthquakes(SyncTrigger::Artisan);

    expect($firstAuto->fresh()->source_type)->toBe(EarthquakeSource::Auto)
        ->and(Earthquake::latestHighlight()->first()->region)->toBe('Bandung Selatan');
});

test('syncEarthquakes persists working feeds on partial outage and logs null http_status on timeout', function () {
    Http::fake([
        'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json' => Http::response([
            'Infogempa' => [
                'gempa' => [
                    [
                        'DateTime' => '2026-12-03T11:32:10+00:00',
                        'Coordinates' => '-8.37,121.40',
                        'Magnitude' => '5.5',
                        'Kedalaman' => '10 km',
                        'Wilayah' => 'NTT',
                        'Potensi' => 'Tidak berpotensi tsunami',
                    ],
                ],
            ],
        ]),
        'https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json' => Http::response([], 500),
        'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json' => Http::response([], 503),
    ]);

    $service = app(BmkgSyncService::class);
    $partialLog = $service->syncEarthquakes(SyncTrigger::System);

    expect($partialLog->status)->toBe(SyncStatus::Failed)
        ->and($partialLog->http_status)->toBe(503)
        ->and($partialLog->records_synced)->toBe(1)
        ->and(Earthquake::count())->toBe(1);

    // Timeout across all feeds must preserve cached MySQL rows and log http_status = null.
    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $timeoutLog = $service->syncEarthquakes(SyncTrigger::System);

    expect($timeoutLog->status)->toBe(SyncStatus::Failed)
        ->and($timeoutLog->http_status)->toBeNull()
        ->and($timeoutLog->error_message)->toContain('Connection timed out')
        ->and(Earthquake::count())->toBe(1);
});

test('ensureFreshEarthquakes respects 10-minute fresh TTL and 2-minute failure cooldown', function () {
    Cache::flush();

    Http::fake(fn () => throw new ConnectionException('Upstream timeout'));

    $service = app(BmkgSyncService::class);
    $service->ensureFreshEarthquakes();
    $service->ensureFreshEarthquakes();

    expect(SyncLog::where('source', SyncSource::BmkgGempa->value)->count())->toBe(1);

    SyncLog::where('source', SyncSource::BmkgGempa->value)->update([
        'status' => SyncStatus::Success,
        'created_at' => now()->subMinutes(5),
    ]);

    $service->ensureFreshEarthquakes();

    expect(SyncLog::where('source', SyncSource::BmkgGempa->value)->count())->toBe(1);
});

test('syncWeatherAlerts normalizes provinces, deactivates absent alerts, and preserves active alerts on HTTP 500 or timeout', function () {
    $rssFirst = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Hujan Lebat disertai Petir di Jakarta</title>
      <link>https://www.bmkg.go.id/alerts/nowcast/id/JKT1.xml</link>
      <description>Hujan lebat di Kemayoran, Menteng.</description>
      <guid>guid-jkt-1</guid>
      <pubDate>Sat, 05 Dec 2026 22:00:00 +0700</pubDate>
    </item>
    <item>
      <title>Hujan Lebat disertai Petir di Yogyakarta</title>
      <link>https://www.bmkg.go.id/alerts/nowcast/id/DIY1.xml</link>
      <description>Hujan lebat di Tegalrejo.</description>
      <guid>guid-diy-1</guid>
      <pubDate>Sat, 05 Dec 2026 22:00:00 +0700</pubDate>
    </item>
  </channel>
</rss>
XML;

    $rssSecond = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Hujan Lebat disertai Petir di Jakarta</title>
      <link>https://www.bmkg.go.id/alerts/nowcast/id/JKT1.xml</link>
      <description>Hujan lebat di Kemayoran, Menteng.</description>
      <guid>guid-jkt-1</guid>
      <pubDate>Sat, 05 Dec 2026 22:00:00 +0700</pubDate>
    </item>
  </channel>
</rss>
XML;

    Http::fakeSequence('https://www.bmkg.go.id/alerts/nowcast/id')
        ->push($rssFirst, 200)
        ->push($rssSecond, 200)
        ->push('Server Error', 500);

    $service = app(BmkgSyncService::class);

    $firstLog = $service->syncWeatherAlerts(SyncTrigger::Artisan);
    expect($firstLog->status)->toBe(SyncStatus::Success)
        ->and(WeatherAlert::where('province', 'DKI Jakarta')->where('is_active', true)->count())->toBe(1)
        ->and(WeatherAlert::where('province', 'Daerah Istimewa Yogyakarta')->where('is_active', true)->count())->toBe(1);

    $secondLog = $service->syncWeatherAlerts(SyncTrigger::Artisan);
    expect($secondLog->status)->toBe(SyncStatus::Success)
        ->and(WeatherAlert::where('province', 'DKI Jakarta')->first()->is_active)->toBeTrue()
        ->and(WeatherAlert::where('province', 'Daerah Istimewa Yogyakarta')->first()->is_active)->toBeFalse();

    $failedLog = $service->syncWeatherAlerts(SyncTrigger::System);
    expect($failedLog->status)->toBe(SyncStatus::Failed)
        ->and(WeatherAlert::where('province', 'DKI Jakarta')->first()->is_active)->toBeTrue();

    Http::fake(fn () => throw new ConnectionException('Nowcast timeout'));
    $timeoutLog = $service->syncWeatherAlerts(SyncTrigger::System);

    expect($timeoutLog->status)->toBe(SyncStatus::Failed)
        ->and($timeoutLog->http_status)->toBeNull()
        ->and(WeatherAlert::where('province', 'DKI Jakarta')->first()->is_active)->toBeTrue();
});

test('syncWeatherForecast recomputes current dynamically in UTC for WIT locations and falls back to stale cache', function () {
    Cache::flush();
    $this->travelTo(now()->setDateTime(2026, 12, 5, 10, 0, 0));

    Http::fakeSequence('https://api.bmkg.go.id/publik/prakiraan-cuaca*')
        ->push([
            'lokasi' => [
                'adm4' => '91.71.01.1001',
                'provinsi' => 'Papua',
                'kotkab' => 'Kota Jayapura',
                'kecamatan' => 'Jayapura Utara',
                'desa' => 'Gurabesi',
                'lat' => -2.5264,
                'lon' => 140.6569,
                'timezone' => '+0900',
            ],
            'data' => [
                [
                    'cuaca' => [
                        [
                            [
                                't' => 29,
                                'hu' => 75,
                                'ws' => 4.0,
                                'wd' => 'E',
                                'tcc' => 40,
                                'tp' => 0,
                                'weather_desc' => 'Cerah Berawan',
                                'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah berawan-am.svg',
                                'utc_datetime' => '2026-12-05 03:00:00',
                                'local_datetime' => '2026-12-05 12:00:00',
                            ],
                            [
                                't' => 31,
                                'hu' => 70,
                                'ws' => 6.0,
                                'wd' => 'NE',
                                'tcc' => 50,
                                'tp' => 0,
                                'weather_desc' => 'Berawan',
                                'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/berawan-pm.svg',
                                'utc_datetime' => '2026-12-05 04:00:00',
                                'local_datetime' => '2026-12-05 13:00:00',
                            ],
                        ],
                    ],
                ],
            ],
        ], 200)
        ->push([], 500);

    $service = app(BmkgSyncService::class);
    $fresh = $service->syncWeatherForecast('91.71.01.1001', SyncTrigger::System);

    expect($fresh['status'])->toBe(ExternalFetchStatus::Ok)
        ->and($fresh['data']['is_stale'])->toBeFalse()
        ->and($fresh['data']['location']['timezone'])->toBe('Asia/Jayapura')
        ->and($fresh['data']['current']['temperature_c'])->toBe(29)
        ->and($fresh['data']['current']['icon_url'])->toContain('cerah%20berawan-am.svg');

    // Advance 65 minutes within the 2-hour cache window; current must update dynamically without refetching BMKG.
    $this->travel(65)->minutes();
    $cachedDynamic = $service->syncWeatherForecast('91.71.01.1001', SyncTrigger::System);

    expect($cachedDynamic['status'])->toBe(ExternalFetchStatus::Ok)
        ->and($cachedDynamic['data']['current']['temperature_c'])->toBe(31);

    Cache::forget('weather:fresh:91.71.01.1001');

    $stale = $service->syncWeatherForecast('91.71.01.1001', SyncTrigger::System);
    expect($stale['status'])->toBe(ExternalFetchStatus::Stale)
        ->and($stale['data']['is_stale'])->toBeTrue()
        ->and($stale['data']['current']['temperature_c'])->toBe(31);
});

test('siagatara:sync-bmkg command exits non-zero on invalid source or failed sync', function () {
    $this->artisan('siagatara:sync-bmkg --source=invalid')
        ->assertExitCode(1);

    Http::fake([
        'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('Down', 503),
    ]);

    $this->artisan('siagatara:sync-bmkg --source=nowcast')
        ->assertExitCode(1);
});
