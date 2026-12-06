<?php

use App\Enums\EarthquakeSource;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WatchedLocation;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function markBmkgFeedsFresh(): void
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

test('guests are redirected to login when visiting watched locations', function () {
    $this->get('/pantauan')->assertRedirect('/login');
});

test('watched locations board renders cached weather without issuing BMKG weather HTTP requests', function () {
    Http::fake();
    markBmkgFeedsFresh();

    $user = User::factory()->create(['role' => UserRole::User]);

    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Rumah Kemayoran',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.1619,
        'longitude' => 106.8473,
        'weather_cache_json' => [
            'location' => [
                'adm4_code' => '31.71.03.1001',
                'timezone' => 'Asia/Jakarta',
            ],
            'current' => [
                'local_datetime' => now()->format('Y-m-d H:i:s'),
                'temperature_c' => 31,
                'humidity_pct' => 74,
                'weather_desc' => 'Cerah Berawan',
                'icon_url' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah%20berawan-am.svg',
            ],
            'days' => [],
        ],
        'weather_synced_at' => now()->subMinutes(15),
    ]);

    $this->actingAs($user)
        ->get('/pantauan')
        ->assertOk()
        ->assertSee('1 / 5 Lokasi')
        ->assertSee('Rumah Kemayoran')
        ->assertSee('31.71.03.1001')
        ->assertSee('31°C')
        ->assertSee('Cerah Berawan')
        ->assertSee('74%')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG');

    Http::assertNothingSent();
});

test('watched locations computes Haversine proximity against latest earthquake and handles null coordinates', function () {
    Http::fake();
    markBmkgFeedsFresh();

    $user = User::factory()->create(['role' => UserRole::User]);
    $occurredAt = now()->subHours(1);

    // Older timestamp tie: auto must win over terkini per glossary
    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'terkini-tie'),
        'occurred_at' => $occurredAt,
        'magnitude' => 5.4,
        'depth_km' => 15,
        'latitude' => -1.0,
        'longitude' => 120.0,
        'region' => 'Sulawesi Tengah',
        'source_type' => EarthquakeSource::Terkini,
        'synced_at' => now(),
    ]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'auto-tie'),
        'occurred_at' => $occurredAt,
        'magnitude' => 5.8,
        'depth_km' => 10,
        'latitude' => -6.9000,
        'longitude' => 107.6000,
        'region' => 'Bandung Jawa Barat',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Pos Dekat Bandung',
        'adm4_code' => '32.73.01.1001',
        'province' => 'Jawa Barat',
        'regency' => 'Kota Bandung',
        'district' => 'Sukasari',
        'village' => 'Isola',
        'latitude' => -6.8600,
        'longitude' => 107.5900,
    ]);

    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Pos Jauh Surabaya',
        'adm4_code' => '35.78.01.1001',
        'province' => 'Jawa Timur',
        'regency' => 'Kota Surabaya',
        'district' => 'Karang Pilang',
        'village' => 'Warugunung',
        'latitude' => -7.3300,
        'longitude' => 112.6900,
    ]);

    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Pos Tanpa Koordinat',
        'adm4_code' => '51.71.01.1001',
        'province' => 'Bali',
        'regency' => 'Kota Denpasar',
        'district' => 'Denpasar Selatan',
        'village' => 'Sanur',
        'latitude' => null,
        'longitude' => null,
    ]);

    $response = $this->actingAs($user)
        ->get('/pantauan')
        ->assertOk()
        ->assertSee('M 5.8')
        ->assertSee('Bandung Jawa Barat')
        ->assertSee('Pos Dekat Bandung')
        ->assertSee('Dekat Episenter (< 150 km)')
        ->assertSee('Pos Jauh Surabaya')
        ->assertSee('Pos Tanpa Koordinat')
        ->assertSee('Menunggu sinkronisasi koordinat')
        ->assertSee('Belum disinkronkan');

    // Only 1 location is near epicenter (< 150 km)
    $response->assertSee('1 Dekat Episenter (< 150 km)');
});

test('watched locations performs two-tier smart nowcast matching without false positives', function () {
    Http::fake();
    markBmkgFeedsFresh();

    $user = User::factory()->create(['role' => UserRole::User]);

    // Tier 1 alert enumerating specific regency/district in Jawa Barat
    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'jabar-specific'),
        'title' => 'Peringatan Dini Cuaca Jawa Barat',
        'province' => 'Jawa Barat',
        'description' => 'Hujan lebat disertai petir berpotensi terjadi di Kabupaten Bogor, Kec. Cisarua, dan Kota Depok.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JBR1.xml',
        'published_at' => now()->subMinutes(10),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    // Tier 2 alert in DKI Jakarta without specific district/regency enumeration
    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'dki-province-wide'),
        'title' => 'Peringatan Dini Cuaca Jakarta',
        'province' => 'DKI Jakarta',
        'description' => 'Waspada potensi hujan sedang hingga lebat disertai angin kencang di sebagian wilayah.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JKT1.xml',
        'published_at' => now()->subMinutes(5),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    // Location 1: Matches Tier 1 (Cisarua / Bogor)
    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Villa Cisarua',
        'adm4_code' => '32.01.25.2001',
        'province' => 'Jawa Barat',
        'regency' => 'Kabupaten Bogor',
        'district' => 'Cisarua',
        'village' => 'Tugu Selatan',
        'latitude' => -6.69,
        'longitude' => 106.98,
    ]);

    // Location 2: Same province (Jawa Barat), but different regency/district -> must NOT falsely trigger
    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Kantor Cirebon',
        'adm4_code' => '32.74.01.1001',
        'province' => 'Jawa Barat',
        'regency' => 'Kota Cirebon',
        'district' => 'Kejaksan',
        'village' => 'Kesenden',
        'latitude' => -6.71,
        'longitude' => 108.56,
    ]);

    // Location 3: Matches Tier 2 province-wide fallback in DKI Jakarta
    WatchedLocation::query()->create([
        'user_id' => $user->id,
        'label' => 'Apartemen Kemayoran',
        'adm4_code' => '31.71.03.1001',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Kemayoran',
        'village' => 'Gunung Sahari Selatan',
        'latitude' => -6.16,
        'longitude' => 106.84,
    ]);

    $this->actingAs($user)
        ->get('/pantauan')
        ->assertOk()
        ->assertSee('Waspada Cuaca · Kecamatan Cisarua')
        ->assertSee('Waspada Cuaca · Provinsi DKI Jakarta')
        ->assertSee('Kondisi Normal · Tidak Ada Nowcast')
        ->assertSee('2 Waspada Cuaca')
        ->assertSee(route('weather-alerts.index', ['province' => 'Jawa Barat']))
        ->assertSee(route('weather-alerts.index', ['province' => 'DKI Jakarta']));
});
