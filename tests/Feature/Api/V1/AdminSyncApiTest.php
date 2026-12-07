<?php

use App\Enums\EarthquakeSource;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WeatherAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function fakeWorkingBmkgFeeds(): void
{
    Http::fake([
        'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json' => Http::response([
            'Infogempa' => [
                'gempa' => [
                    [
                        'DateTime' => '2026-12-07T08:00:00+00:00',
                        'Coordinates' => '-8.37,121.40',
                        'Magnitude' => '5.5',
                        'Kedalaman' => '10 km',
                        'Wilayah' => '35 km TimurLaut MBAY-NAGEKEO-NTT',
                        'Potensi' => 'Tidak berpotensi tsunami',
                    ],
                ],
            ],
        ], 200),
        'https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json' => Http::response([
            'Infogempa' => ['gempa' => []],
        ], 200),
        'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json' => Http::response([
            'Infogempa' => [
                'gempa' => [
                    'DateTime' => '2026-12-07T09:00:00+00:00',
                    'Coordinates' => '-7.10,107.60',
                    'Magnitude' => '4.8',
                    'Kedalaman' => '12 km',
                    'Wilayah' => 'Bandung Selatan',
                    'Potensi' => 'Gempa ini dirasakan untuk diteruskan pada masyarakat',
                ],
            ],
        ], 200),
        'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response(<<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Hujan Lebat disertai Petir di Jakarta</title>
      <link>https://www.bmkg.go.id/alerts/nowcast/id/JKT1.xml</link>
      <description>Hujan lebat di Kemayoran.</description>
      <guid>guid-jkt-1</guid>
      <pubDate>Mon, 07 Dec 2026 15:00:00 +0700</pubDate>
    </item>
  </channel>
</rss>
XML, 200),
    ]);
}

test('admin sync endpoint requires sanctum authentication and admin role', function () {
    $this->postJson('/api/v1/admin/sync')->assertUnauthorized();

    $regularUser = User::factory()->create(['role' => UserRole::User]);
    $token = $regularUser->createToken('user-client')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/admin/sync')
        ->assertForbidden();
});

test('admin sync endpoint validates source parameter in Indonesian', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $token = $admin->createToken('admin-client')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/admin/sync', ['source' => 'invalid-source'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['source']);
});

test('admin sync executes all, gempa, and nowcast with SyncTrigger::Admin and bypasses lazy cooldown', function () {
    Cache::flush();

    // Seed a recent failed sync log to prove Admin sync bypasses the 2-minute lazy failure cooldown
    SyncLog::create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Failed,
        'records_synced' => 0,
        'http_status' => 500,
        'duration_ms' => 100,
        'error_message' => 'Cooldown active',
        'created_at' => now(),
    ]);

    fakeWorkingBmkgFeeds();

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $token = $admin->createToken('admin-client')->plainTextToken;

    // Default source=all
    $responseAll = $this->withToken($token)
        ->postJson('/api/v1/admin/sync');

    $responseAll->assertOk()
        ->assertJsonPath('overall_status', 'success')
        ->assertJsonCount(2, 'logs')
        ->assertJsonPath('logs.0.triggered_by', 'admin')
        ->assertJsonPath('logs.0.status', 'success')
        ->assertJsonPath('logs.0.status_label', 'Berhasil')
        ->assertJsonPath('logs.1.triggered_by', 'admin')
        ->assertJsonStructure([
            'overall_status',
            'message',
            'synced_at',
            'duration_ms',
            'logs' => [
                '*' => [
                    'id',
                    'source',
                    'source_label',
                    'triggered_by',
                    'status',
                    'status_label',
                    'records_synced',
                    'http_status',
                    'duration_ms',
                    'error_message',
                    'created_at',
                ],
            ],
        ]);

    expect(Earthquake::count())->toBe(2)
        ->and(WeatherAlert::active()->count())->toBe(1);

    // source=gempa
    $responseGempa = $this->withToken($token)
        ->postJson('/api/v1/admin/sync', ['source' => 'gempa']);

    $responseGempa->assertOk()
        ->assertJsonPath('overall_status', 'success')
        ->assertJsonCount(1, 'logs')
        ->assertJsonPath('logs.0.source', 'bmkg_gempa')
        ->assertJsonPath('logs.0.triggered_by', 'admin');

    // source=nowcast
    $responseNowcast = $this->withToken($token)
        ->postJson('/api/v1/admin/sync', ['source' => 'nowcast']);

    $responseNowcast->assertOk()
        ->assertJsonPath('overall_status', 'success')
        ->assertJsonCount(1, 'logs')
        ->assertJsonPath('logs.0.source', 'bmkg_nowcast')
        ->assertJsonPath('logs.0.triggered_by', 'admin');
});

test('admin sync returns HTTP 200 with partial status when one BMKG feed fails and another succeeds', function () {
    Http::fake([
        'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json' => Http::response(['Infogempa' => ['gempa' => []]], 200),
        'https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json' => Http::response(['Infogempa' => ['gempa' => []]], 200),
        'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json' => Http::response([
            'Infogempa' => [
                'gempa' => [
                    'DateTime' => '2026-12-07T09:00:00+00:00',
                    'Coordinates' => '-7.10,107.60',
                    'Magnitude' => '4.8',
                    'Kedalaman' => '12 km',
                    'Wilayah' => 'Bandung Selatan',
                ],
            ],
        ], 200),
        'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('Server Error', 500),
    ]);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $token = $admin->createToken('admin-client')->plainTextToken;

    $response = $this->withToken($token)
        ->postJson('/api/v1/admin/sync', ['source' => 'all']);

    $response->assertOk()
        ->assertJsonPath('overall_status', 'partial')
        ->assertJsonCount(2, 'logs');

    $logs = collect($response->json('logs'));
    expect($logs->firstWhere('source', 'bmkg_gempa')['status'])->toBe('success')
        ->and($logs->firstWhere('source', 'bmkg_nowcast')['status'])->toBe('failed')
        ->and($logs->firstWhere('source', 'bmkg_nowcast')['http_status'])->toBe(500);
});

test('admin sync returns HTTP 200 with failed status on full outage while preserving cached MySQL records', function () {
    $cachedEq = Earthquake::create([
        'event_hash' => hash('sha256', 'cached-eq'),
        'occurred_at' => now()->subHour(),
        'magnitude' => 5.1,
        'depth_km' => 10,
        'latitude' => -7.0,
        'longitude' => 107.0,
        'region' => 'Cached Region',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now()->subHour(),
    ]);

    $cachedAlert = WeatherAlert::create([
        'alert_hash' => hash('sha256', 'cached-alert'),
        'title' => 'Cached Alert',
        'province' => 'DKI Jakarta',
        'description' => 'Kemayoran',
        'source_url' => 'https://bmkg.go.id/cached',
        'published_at' => now()->subHour(),
        'is_active' => true,
        'synced_at' => now()->subHour(),
    ]);

    Http::fake([
        'https://data.bmkg.go.id/*' => Http::response('Server Error', 500),
        'https://www.bmkg.go.id/*' => Http::response('Server Error', 500),
    ]);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $token = $admin->createToken('admin-client')->plainTextToken;

    $response = $this->withToken($token)
        ->postJson('/api/v1/admin/sync');

    $response->assertOk()
        ->assertJsonPath('overall_status', 'failed')
        ->assertJsonCount(2, 'logs');

    expect(Earthquake::find($cachedEq->id))->not->toBeNull()
        ->and(WeatherAlert::find($cachedAlert->id)?->is_active)->toBeTrue();
});
