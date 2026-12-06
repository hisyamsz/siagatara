<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\PopularLocation;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WatchedLocation;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('home page renders highlight earthquake, active ticker, verified-only reports, map toggles, and zero weather requests', function () {
    Http::fake([
        'data.bmkg.go.id/DataMKG/TEWS/*' => Http::response(['Infogempa' => ['gempa' => []]], 200),
        'www.bmkg.go.id/alerts/nowcast/*' => Http::response(<<<'XML'
            <rss><channel><item>
                <title>Peringatan Hujan Lebat Jawa Barat</title>
                <link>https://www.bmkg.go.id/alerts/nowcast/id/1</link>
                <description>Berpotensi hujan lebat disertai angin kencang.</description>
                <pubDate>Sat, 06 Dec 2026 00:00:00 +0700</pubDate>
            </item></channel></rss>
        XML, 200),
        'api.bmkg.go.id/*' => Http::response([], 500),
    ]);

    PopularLocation::query()->create([
        'label' => 'Jakarta Pusat',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Kemayoran',
        'latitude' => -6.1667,
        'longitude' => 106.8500,
        'sort_order' => 1,
    ]);

    $highlight = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'highlight-eq-1'),
        'source_type' => EarthquakeSource::Auto,
        'occurred_at' => now()->subMinutes(10),
        'magnitude' => 5.6,
        'depth_km' => 12,
        'latitude' => -7.25,
        'longitude' => 107.85,
        'region' => 'Garut Jawa Barat Sorotan',
        'potential' => 'Tidak berpotensi tsunami',
        'felt_mmi' => 'III-IV Garut',
        'synced_at' => now(),
    ]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'terkini-eq-2'),
        'source_type' => EarthquakeSource::Terkini,
        'occurred_at' => now()->subMinutes(2),
        'magnitude' => 5.1,
        'depth_km' => 20,
        'latitude' => -6.50,
        'longitude' => 105.50,
        'region' => 'Selat Sunda Terkini',
        'synced_at' => now(),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'nowcast-01'),
        'province' => 'Jawa Barat',
        'title' => 'Peringatan Hujan Lebat Jawa Barat',
        'description' => 'Berpotensi hujan lebat disertai angin kencang.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/1',
        'published_at' => now()->subMinutes(15),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    $user = User::factory()->create(['name' => 'Warga Pengamat']);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'earthquake_id' => $highlight->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'status' => ReportStatus::Verified,
        'location_name' => 'Alun-Alun Garut',
        'latitude' => -7.21,
        'longitude' => 107.90,
        'description' => 'Getaran terasa cukup kuat selama lima detik.',
        'admin_note' => 'RAHASIA_MODERATOR_VERIFIED',
        'verified_at' => now()->subMinutes(3),
    ]);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'status' => ReportStatus::Pending,
        'location_name' => 'Laporan Pending Tersembunyi',
        'latitude' => -6.20,
        'longitude' => 106.80,
        'description' => 'Belum dimoderasi.',
        'admin_note' => 'RAHASIA_MODERATOR_PENDING',
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Garut Jawa Barat Sorotan')
        ->assertSee('NOWCAST AKTIF')
        ->assertSee('Peringatan Hujan Lebat Jawa Barat')
        ->assertSee('Alun-Alun Garut')
        ->assertSee('Layer 1 · Gempa BMKG')
        ->assertSee('Layer 2 · Laporan Warga')
        ->assertSee('Fokus Indonesia')
        ->assertSee('Jakarta Pusat')
        ->assertSee('31.71.03.1001')
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('Laporan Pending Tersembunyi')
        ->assertDontSee('RAHASIA_MODERATOR_VERIFIED')
        ->assertDontSee('RAHASIA_MODERATOR_PENDING')
        ->assertDontSee('.mmi.jpg');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.bmkg.go.id'));
});

test('home page hides nowcast ticker when inactive and serves MySQL cache on BMKG HTTP 500', function () {
    Http::fake([
        '*' => Http::response('Upstream Down', 500),
    ]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'fallback-eq-1'),
        'source_type' => EarthquakeSource::Terkini,
        'occurred_at' => now()->subHour(),
        'magnitude' => 4.2,
        'depth_km' => 10,
        'latitude' => -8.10,
        'longitude' => 115.10,
        'region' => 'Bali Fallback Cache',
        'synced_at' => now()->subHour(),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'nowcast-old'),
        'province' => 'Bali',
        'title' => 'Arsip Peringatan Bali',
        'description' => 'Sudah berakhir.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/2',
        'published_at' => now()->subDay(),
        'is_active' => false,
        'synced_at' => now()->subDay(),
    ]);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Bali Fallback Cache')
        ->assertDontSee('NOWCAST AKTIF')
        ->assertDontSee('Arsip Peringatan Bali');

    expect(SyncLog::query()->where('source', SyncSource::BmkgGempa)->where('status', SyncStatus::Failed)->exists())->toBeTrue();
});

test('home page uses signed-in user first watched location and warm weather cache without upstream weather calls', function () {
    Http::fake([
        'data.bmkg.go.id/DataMKG/TEWS/*' => Http::response(['Infogempa' => ['gempa' => []]], 200),
        'www.bmkg.go.id/alerts/nowcast/*' => Http::response('<rss><channel></channel></rss>', 200),
    ]);

    $user = User::factory()->create();
    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'adm4_code' => '32.73.01.1001',
        'label' => 'Rumah Bandung',
        'province' => 'Jawa Barat',
        'regency' => 'Kota Bandung',
        'district' => 'Sukasari',
        'village' => 'Isola',
        'latitude' => -6.86,
        'longitude' => 107.59,
    ]);

    Cache::put('weather:fresh:32.73.01.1001', [
        'location' => ['adm4_code' => '32.73.01.1001', 'timezone' => 'Asia/Jakarta'],
        'current' => [
            'temperature_c' => 24,
            'weather_desc' => 'Cerah Berawan',
            'humidity_pct' => 75,
            'wind_speed_kmh' => 12,
            'wind_direction' => 'SE',
            'icon_url' => '',
        ],
        'days' => [],
    ], 3600);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Rumah Bandung')
        ->assertSee('Sukasari, Jawa Barat')
        ->assertSee('data-cached="true"', false)
        ->assertSee('24°C')
        ->assertSee('Cerah Berawan');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.bmkg.go.id'));
});
