<?php

use App\Enums\EarthquakeSource;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\Earthquake;
use App\Models\PopularLocation;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WatchedLocation;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function markApiFeedsFresh(): void
{
    foreach ([SyncSource::BmkgGempa, SyncSource::BmkgNowcast] as $source) {
        SyncLog::query()->create([
            'source' => $source,
            'triggered_by' => SyncTrigger::System,
            'status' => SyncStatus::Success,
            'records_synced' => 5,
            'duration_ms' => 100,
            'synced_at' => now()->subMinutes(2),
        ]);
    }
}

test('unauthenticated callers receive 401 across all watched-locations api endpoints', function () {
    $owner = User::factory()->create(['role' => UserRole::User]);

    $location = WatchedLocation::query()->create([
        'user_id' => $owner->id,
        'label' => 'Rumah Kemayoran',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
    ]);

    $this->getJson('/api/v1/watched-locations')->assertUnauthorized();

    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Rumah Baru',
        'adm4_code' => '31.71.03.1001',
    ])->assertUnauthorized();

    $this->deleteJson("/api/v1/watched-locations/{$location->id}")->assertUnauthorized();
});

test('get watched-locations returns enriched user locations newest first with proximity, two-tier nowcast, weather, and meta', function () {
    Http::fake();
    markApiFeedsFresh();

    $user = User::factory()->create(['role' => UserRole::User]);
    $otherUser = User::factory()->create(['role' => UserRole::User]);

    // Other user's location must never appear
    WatchedLocation::query()->create([
        'user_id' => $otherUser->id,
        'label' => 'Lokasi Orang Lain',
        'adm4_code' => '32.71.03.1001',
        'province' => 'Jawa Barat',
        'regency' => 'Kota Bogor',
        'district' => 'Bogor Tengah',
        'village' => 'Paledang',
        'latitude' => -6.5971,
        'longitude' => 106.7949,
    ]);

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'api-quake-1'),
        'occurred_at' => now()->subMinutes(10),
        'magnitude' => 5.4,
        'depth_km' => 12,
        'latitude' => -6.2000,
        'longitude' => 106.8500,
        'region' => 'Pusat Jakarta',
        'potential' => 'Tidak berpotensi tsunami',
        'felt_mmi' => 'III Jakarta',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    $specificAlert = WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'api-alert-jabar'),
        'title' => 'Hujan Lebat di Bogor',
        'province' => 'Jawa Barat',
        'description' => 'Berpotensi hujan lebat di Kecamatan Cisarua, Megamendung.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/jabar.xml',
        'published_at' => now()->subMinutes(15),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    $provinceAlert = WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'api-alert-dki'),
        'title' => 'Angin Kencang DKI Jakarta',
        'province' => 'Jakarta',
        'description' => 'Waspada angin kencang di seluruh wilayah.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/dki.xml',
        'published_at' => now()->subMinutes(5),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    $slotLocal = now('Asia/Jakarta')->format('Y-m-d H:00:00');

    // Older location: Cisarua (near epicenter < 150km, specific kecamatan match)
    $olderLocation = WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Vila Cisarua',
        'adm4_code' => '32.01.25.2001',
        'province' => 'Jawa Barat',
        'regency' => 'Kabupaten Bogor',
        'district' => 'Cisarua',
        'village' => 'Tugu Selatan',
        'latitude' => -6.6700,
        'longitude' => 106.9400,
        'weather_cache_json' => [
            'location' => ['adm4_code' => '32.01.25.2001', 'timezone' => 'Asia/Jakarta'],
            'current' => [
                'local_datetime' => $slotLocal,
                'temperature_c' => 24,
                'humidity_pct' => 88,
                'weather_desc' => 'Hujan Ringan',
                'icon_url' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/hujan%20ringan-am.svg',
            ],
            'days' => [],
        ],
        'weather_synced_at' => now()->subMinutes(10),
    ]);

    // Newer location: Kemayoran (near epicenter < 150km, province-wide match)
    $newerLocation = WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Rumah Kemayoran',
        'adm4_code' => '31.71.03.1001',
        'province' => 'Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.1619,
        'longitude' => 106.8473,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/watched-locations')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newerLocation->id)
        ->assertJsonPath('data.0.label', 'Rumah Kemayoran')
        ->assertJsonPath('data.0.province', 'DKI Jakarta')
        ->assertJsonPath('data.0.proximity.is_near_epicenter', true)
        ->assertJsonPath('data.0.nowcast.is_alert', true)
        ->assertJsonPath('data.0.nowcast.scope_label', 'Provinsi DKI Jakarta')
        ->assertJsonPath('data.0.nowcast.alert.id', $provinceAlert->id)
        ->assertJsonPath('data.1.id', $olderLocation->id)
        ->assertJsonPath('data.1.weather.current.temperature_c', 24)
        ->assertJsonPath('data.1.weather.current.weather_desc', 'Hujan Ringan')
        ->assertJsonPath('data.1.proximity.is_near_epicenter', true)
        ->assertJsonPath('data.1.nowcast.is_alert', true)
        ->assertJsonPath('data.1.nowcast.scope_label', 'Kecamatan Cisarua')
        ->assertJsonPath('data.1.nowcast.alert.id', $specificAlert->id)
        ->assertJsonPath('meta.quota_used', 2)
        ->assertJsonPath('meta.quota_max', 5)
        ->assertJsonPath('meta.near_epicenter_count', 2)
        ->assertJsonPath('meta.nowcast_alert_count', 2)
        ->assertJsonPath('meta.latest_earthquake.id', $earthquake->id);

    expect($response->json('data.0.proximity.distance_km'))->toBeFloat()->toBeLessThan(150.0);

    // Ensure no synchronous BMKG weather requests were made during GET
    Http::assertNothingSent();
});

function fakeApiBmkgWeatherPayload(string $adm4 = '35.78.01.1001', float $lat = -7.2575, float $lon = 112.7521): array
{
    $slotLocal = now('Asia/Jakarta')->format('Y-m-d H:00:00');
    $slotUtc = now('UTC')->format('Y-m-d H:00:00');

    return [
        'lokasi' => [
            'adm4' => $adm4,
            'provinsi' => 'Jawa Timur',
            'kotkab' => 'Kota Surabaya',
            'kecamatan' => 'Genteng',
            'desa' => 'Embong Kaliasin',
            'lat' => $lat,
            'lon' => $lon,
            'timezone' => 'Asia/Jakarta',
        ],
        'data' => [
            [
                'lokasi' => [
                    'adm4' => $adm4,
                    'provinsi' => 'Jawa Timur',
                    'kotkab' => 'Kota Surabaya',
                    'kecamatan' => 'Genteng',
                    'desa' => 'Embong Kaliasin',
                    'lat' => $lat,
                    'lon' => $lon,
                    'timezone' => 'Asia/Jakarta',
                ],
                'cuaca' => [
                    [
                        [
                            'local_datetime' => $slotLocal,
                            'utc_datetime' => $slotUtc,
                            't' => 32,
                            'hu' => 68,
                            'ws' => 12,
                            'wd' => 'E',
                            'tcc' => 30,
                            'tp' => 0,
                            'weather_desc' => 'Cerah',
                            'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah-am.svg',
                        ],
                    ],
                ],
            ],
        ],
    ];
}

test('post watched-locations auto-resolves region from popular location using only label and adm4_code', function () {
    markApiFeedsFresh();

    PopularLocation::query()->create([
        'label' => 'Jakarta Pusat',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.1619,
        'longitude' => 106.8473,
        'sort_order' => 1,
    ]);

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response([], 500),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Kantor Pusat',
        'adm4_code' => '31.71.03.1001',
    ])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Kantor Pusat')
        ->assertJsonPath('data.adm4_code', '31.71.03.1001')
        ->assertJsonPath('data.province', 'DKI Jakarta')
        ->assertJsonPath('data.regency', 'Kota Adm. Jakarta Pusat')
        ->assertJsonPath('data.district', 'Kemayoran')
        ->assertJsonPath('data.village', 'Gunung Sahari Selatan')
        ->assertJsonPath('data.latitude', -6.1619)
        ->assertJsonPath('data.longitude', 106.8473);
});

test('post watched-locations auto-resolves region and weather from faked bmkg using only label and adm4_code', function () {
    markApiFeedsFresh();

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response(fakeApiBmkgWeatherPayload('35.78.01.1001'), 200),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Cabang Surabaya',
        'adm4_code' => '35.78.01.1001',
    ])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Cabang Surabaya')
        ->assertJsonPath('data.adm4_code', '35.78.01.1001')
        ->assertJsonPath('data.province', 'Jawa Timur')
        ->assertJsonPath('data.regency', 'Kota Surabaya')
        ->assertJsonPath('data.district', 'Genteng')
        ->assertJsonPath('data.village', 'Embong Kaliasin')
        ->assertJsonPath('data.latitude', -7.2575)
        ->assertJsonPath('data.longitude', 112.7521)
        ->assertJsonPath('data.weather.current.temperature_c', 32)
        ->assertJsonPath('data.weather.current.weather_desc', 'Cerah');
});

test('post watched-locations handles bmkg failure gracefully with explicit region fields and returns 422 when omitted', function () {
    markApiFeedsFresh();

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => fn () => throw new ConnectionException('Connection timed out'),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);
    Sanctum::actingAs($user);

    // Without explicit region fields and not in PopularLocation -> 422
    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Lokasi Terpencil',
        'adm4_code' => '91.01.01.2001',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province', 'regency', 'district', 'village']);

    // With explicit region fields -> 201 with nullable coordinates
    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Lokasi Terpencil',
        'adm4_code' => '91.01.01.2001',
        'province' => 'Papua',
        'regency' => 'Kabupaten Merauke',
        'district' => 'Merauke',
        'village' => 'Rimbu Jaya',
    ])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Lokasi Terpencil')
        ->assertJsonPath('data.province', 'Papua')
        ->assertJsonPath('data.latitude', null)
        ->assertJsonPath('data.longitude', null);
});

test('post watched-locations enforces 5-location quota and prevents duplicate adm4_code per user', function () {
    markApiFeedsFresh();
    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response(fakeApiBmkgWeatherPayload('35.78.01.1001'), 200),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);

    foreach (range(1, 4) as $index) {
        WatchedLocation::query()->create([
            'user_id' => $user->id,
            'label' => "Lokasi {$index}",
            'adm4_code' => "31.71.0{$index}.1001",
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => "Kelurahan {$index}",
        ]);
    }

    Sanctum::actingAs($user);

    // Duplicate adm4_code -> 422
    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Duplikat',
        'adm4_code' => '31.71.01.1001',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['adm4_code']);

    // 5th location succeeds
    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Lokasi Kelima',
        'adm4_code' => '35.78.01.1001',
    ])->assertCreated();

    // 6th location -> 422 quota error
    $this->postJson('/api/v1/watched-locations', [
        'label' => 'Lokasi Keenam',
        'adm4_code' => '35.78.02.1001',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quota']);
});

test('delete watched-locations deletes own location with 200, rejects cross-user with 403, and returns 404 when missing', function () {
    $owner = User::factory()->create(['role' => UserRole::User]);
    $otherUser = User::factory()->create(['role' => UserRole::User]);

    $location = WatchedLocation::query()->create([
        'user_id' => $owner->id,
        'label' => 'Rumah Kemayoran',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
    ]);

    // Cross-user DELETE -> 403
    Sanctum::actingAs($otherUser);
    $this->deleteJson("/api/v1/watched-locations/{$location->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('watched_locations', ['id' => $location->id]);

    // Nonexistent ID -> 404
    $this->deleteJson('/api/v1/watched-locations/999999')
        ->assertNotFound();

    // Owner DELETE -> 200
    Sanctum::actingAs($owner);
    $this->deleteJson("/api/v1/watched-locations/{$location->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Wilayah "Rumah Kemayoran" telah dihapus dari daftar pantauan.');

    $this->assertDatabaseMissing('watched_locations', ['id' => $location->id]);
});
