<?php

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\PopularLocation;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WatchedLocation;
use App\Services\WatchedLocationLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function markFeedsFreshForLifecycle(): void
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

function fakeBmkgWeatherPayload(string $adm4 = '31.71.03.1001', float $lat = -6.1619, float $lon = 106.8473): array
{
    $slotLocal = now('Asia/Jakarta')->format('Y-m-d H:00:00');
    $slotUtc = now('UTC')->format('Y-m-d H:00:00');

    return [
        'lokasi' => [
            'adm4' => $adm4,
            'provinsi' => 'DKI Jakarta',
            'kotkab' => 'Kota Adm. Jakarta Pusat',
            'kecamatan' => 'Kemayoran',
            'desa' => 'Gunung Sahari Selatan',
            'lat' => $lat,
            'lon' => $lon,
            'timezone' => 'Asia/Jakarta',
        ],
        'data' => [
            [
                'lokasi' => [
                    'adm4' => $adm4,
                    'provinsi' => 'DKI Jakarta',
                    'kotkab' => 'Kota Adm. Jakarta Pusat',
                    'kecamatan' => 'Kemayoran',
                    'desa' => 'Gunung Sahari Selatan',
                    'lat' => $lat,
                    'lon' => $lon,
                    'timezone' => 'Asia/Jakarta',
                ],
                'cuaca' => [
                    [
                        [
                            'local_datetime' => $slotLocal,
                            'utc_datetime' => $slotUtc,
                            't' => 30,
                            'hu' => 75,
                            'ws' => 10,
                            'wd' => 'NE',
                            'tcc' => 40,
                            'tp' => 0,
                            'weather_desc' => 'Cerah Berawan',
                            'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah%20berawan-am.svg',
                        ],
                    ],
                ],
            ],
        ],
    ];
}

test('creating watched location auto-populates coordinates and weather cache from BMKG', function () {
    markFeedsFreshForLifecycle();

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response(fakeBmkgWeatherPayload(), 200),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->post('/pantauan', [
            'label' => 'Rumah Kemayoran',
            'adm4_code' => '31.71.03.1001',
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => 'Gunung Sahari Selatan',
        ])
        ->assertRedirect('/pantauan')
        ->assertSessionHas('status');

    $location = WatchedLocation::query()->where('user_id', $user->id)->firstOrFail();

    expect($location->latitude)->toBe(-6.1619)
        ->and($location->longitude)->toBe(106.8473)
        ->and($location->weather_cache_json)->toBeArray()
        ->and($location->weather_synced_at)->not->toBeNull();
});

test('watched locations renders pre-fill banner and default label from ?adm4= query', function () {
    Http::fake();
    markFeedsFreshForLifecycle();

    PopularLocation::query()->create([
        'label' => 'Kemayoran, Jakarta Pusat',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.1619,
        'longitude' => 106.8473,
        'sort_order' => 1,
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/pantauan?adm4=31.71.03.1001')
        ->assertOk()
        ->assertSee('Konteks Wilayah Diteruskan dari Prakiraan Cuaca')
        ->assertSee('31.71.03.1001')
        ->assertSee('Kemayoran, Jakarta Pusat');
});

test('creation falls back to nullable coordinates on BMKG failure and Sync Now backfills them', function () {
    markFeedsFreshForLifecycle();

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::sequence()
            ->push('Service Unavailable', 500)
            ->push('Service Unavailable', 500)
            ->push('Service Unavailable', 500)
            ->push(fakeBmkgWeatherPayload('32.73.01.1001', -6.8601, 107.5902), 200),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->post('/pantauan', [
            'label' => 'Pos Bandung',
            'adm4_code' => '32.73.01.1001',
            'province' => 'Jawa Barat',
            'regency' => 'Kota Bandung',
            'district' => 'Sukasari',
            'village' => 'Isola',
        ])
        ->assertRedirect('/pantauan');

    $location = WatchedLocation::query()->where('user_id', $user->id)->firstOrFail();

    expect($location->latitude)->toBeNull()
        ->and($location->longitude)->toBeNull()
        ->and($location->weather_cache_json)->toBeNull();

    $this->actingAs($user)
        ->get('/pantauan')
        ->assertOk()
        ->assertSee('Menunggu sinkronisasi koordinat');

    $this->actingAs($user)
        ->post("/pantauan/{$location->id}/sync")
        ->assertRedirect('/pantauan')
        ->assertSessionHas('status');

    $location->refresh();

    expect($location->latitude)->toBe(-6.8601)
        ->and($location->longitude)->toBe(107.5902)
        ->and($location->weather_cache_json)->toBeArray()
        ->and($location->weather_synced_at)->not->toBeNull();

    expect(SyncLog::query()->where('source', SyncSource::BmkgCuaca->value)->where('status', SyncStatus::Success->value)->exists())->toBeTrue();
});

test('Sync Now preserves existing cached weather on BMKG timeout', function () {
    markFeedsFreshForLifecycle();

    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => function () {
            throw new ConnectionException('Connection timed out');
        },
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);
    $cached = fakeBmkgWeatherPayload();

    $location = WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Pos Tersimpan',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.1619,
        'longitude' => 106.8473,
        'weather_cache_json' => $cached,
        'weather_synced_at' => now()->subHours(3),
    ]);

    $this->actingAs($user)
        ->post("/pantauan/{$location->id}/sync")
        ->assertRedirect('/pantauan')
        ->assertSessionHas('warning');

    $location->refresh();
    expect($location->weather_cache_json)->toBe($cached);
});

test('watched locations ?adm4= pre-fill falls back to warm weather cache when not in PopularLocation', function () {
    Http::fake();
    markFeedsFreshForLifecycle();

    $warmPayload = fakeBmkgWeatherPayload('33.74.01.1001', -6.99, 110.42);
    $warmPayload['location']['province'] = 'Jawa Tengah';
    $warmPayload['location']['regency'] = 'Kota Semarang';
    $warmPayload['location']['district'] = 'Semarang Tengah';
    $warmPayload['location']['village'] = 'Miroto';

    Cache::put('weather:fresh:33.74.01.1001', $warmPayload, now()->addHour());

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/pantauan?adm4=33.74.01.1001')
        ->assertOk()
        ->assertSee('33.74.01.1001')
        ->assertSee('Miroto, Semarang Tengah, Kota Semarang, Jawa Tengah');
});

test('WatchedLocationLifecycleService enforces quota and duplicate adm4_code for direct service callers', function () {
    markFeedsFreshForLifecycle();
    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response(fakeBmkgWeatherPayload(), 200),
    ]);

    $user = User::factory()->create(['role' => UserRole::User]);
    $service = app(WatchedLocationLifecycleService::class);

    foreach (range(1, 4) as $index) {
        WatchedLocation::query()->create([
            'user_id' => $user->id,
            'label' => "Lokasi {$index}",
            'adm4_code' => "31.71.0{$index}.1001",
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => "Desa {$index}",
        ]);
    }

    expect(fn () => $service->createForUser($user, [
        'label' => 'Duplikat',
        'adm4_code' => '31.71.01.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Desa 1',
    ]))->toThrow(ValidationException::class);

    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Lokasi 5',
        'adm4_code' => '31.71.05.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Desa 5',
    ]);

    expect(fn () => $service->createForUser($user, [
        'label' => 'Lokasi 6',
        'adm4_code' => '31.71.06.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Desa 6',
    ]))->toThrow(ValidationException::class);
});

test('enforces 5-location quota cap and duplicate adm4_code uniqueness', function () {
    markFeedsFreshForLifecycle();
    Http::fake([
        'api.bmkg.go.id/publik/prakiraan-cuaca*' => Http::response(fakeBmkgWeatherPayload(), 200),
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
            'village' => "Desa {$index}",
        ]);
    }

    // Duplicate adm4_code rejected before quota is full
    $this->actingAs($user)
        ->from('/pantauan')
        ->post('/pantauan', [
            'label' => 'Duplikat',
            'adm4_code' => '31.71.01.1001',
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => 'Desa 1',
        ])
        ->assertRedirect('/pantauan')
        ->assertSessionHasErrors('adm4_code');

    // 5th location succeeds
    $this->actingAs($user)
        ->post('/pantauan', [
            'label' => 'Lokasi 5',
            'adm4_code' => '31.71.05.1001',
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => 'Desa 5',
        ])
        ->assertRedirect('/pantauan');

    // Page shows quota full notice at 5 / 5
    $this->actingAs($user)
        ->get('/pantauan')
        ->assertOk()
        ->assertSee('Kuota Wilayah Pantauan Penuh (5 / 5)');

    // 6th location rejected with quota validation error
    $this->actingAs($user)
        ->from('/pantauan')
        ->post('/pantauan', [
            'label' => 'Lokasi 6',
            'adm4_code' => '31.71.06.1001',
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => 'Desa 6',
        ])
        ->assertRedirect('/pantauan')
        ->assertSessionHasErrors('quota');

    expect($user->watchedLocations()->count())->toBe(5);
});

test('prevents cross-user Sync Now and DELETE with 403 while allowing owner deletion', function () {
    Http::fake();
    markFeedsFreshForLifecycle();

    $owner = User::factory()->create(['role' => UserRole::User]);
    $otherUser = User::factory()->create(['role' => UserRole::User]);

    $location = WatchedLocation::query()->create([
        'user_id' => $owner->id,
        'label' => 'Milik Pemilik',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
    ]);

    $this->actingAs($otherUser)
        ->post("/pantauan/{$location->id}/sync")
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->delete("/pantauan/{$location->id}")
        ->assertForbidden();

    expect(WatchedLocation::query()->whereKey($location->id)->exists())->toBeTrue();

    $this->actingAs($owner)
        ->delete("/pantauan/{$location->id}")
        ->assertRedirect('/pantauan')
        ->assertSessionHas('status');

    expect(WatchedLocation::query()->whereKey($location->id)->exists())->toBeFalse();
});

test('suppresses ?adm4= pre-fill banner when user quota is full (5 / 5)', function () {
    Http::fake();
    markFeedsFreshForLifecycle();

    $user = User::factory()->create(['role' => UserRole::User]);

    foreach (range(1, 5) as $index) {
        WatchedLocation::query()->create([
            'user_id' => $user->id,
            'label' => "Lokasi {$index}",
            'adm4_code' => "31.71.0{$index}.1001",
            'province' => 'DKI Jakarta',
            'regency' => 'Kota Adm. Jakarta Pusat',
            'district' => 'Kemayoran',
            'village' => "Desa {$index}",
        ]);
    }

    $this->actingAs($user)
        ->get('/pantauan?adm4=36.71.01.1001')
        ->assertOk()
        ->assertDontSee('Konteks Wilayah Diteruskan dari Prakiraan Cuaca')
        ->assertSee('Kuota Wilayah Pantauan Penuh (5 / 5)');
});
