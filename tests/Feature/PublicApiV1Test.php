<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WeatherAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('public earthquakes endpoint filters inclusively, validates inputs in Indonesian, and show returns only verified linked reports', function () {
    SyncLog::create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::Artisan,
        'status' => SyncStatus::Success,
        'records_synced' => 2,
        'http_status' => 200,
        'duration_ms' => 120,
        'created_at' => now(),
    ]);

    $autoFelt = Earthquake::create([
        'event_hash' => hash('sha256', 'auto-felt'),
        'occurred_at' => now()->subMinutes(15),
        'magnitude' => 5.2,
        'depth_km' => 10,
        'latitude' => -8.07,
        'longitude' => 120.67,
        'region' => 'Ruteng-Manggarai',
        'potential' => 'Tidak berpotensi tsunami',
        'felt_mmi' => 'III Ruteng',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    $reporter = User::factory()->create(['name' => 'Budi Santoso']);

    CitizenReport::create([
        'user_id' => $reporter->id,
        'earthquake_id' => $autoFelt->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Alun-alun Ruteng',
        'latitude' => -8.61,
        'longitude' => 120.46,
        'description' => 'Getaran terasa cukup kuat.',
        'status' => ReportStatus::Verified,
        'verified_at' => now(),
    ]);

    CitizenReport::create([
        'user_id' => $reporter->id,
        'earthquake_id' => $autoFelt->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Pasar Ruteng',
        'latitude' => -8.62,
        'longitude' => 120.47,
        'description' => 'Belum diverifikasi.',
        'status' => ReportStatus::Pending,
    ]);

    $this->getJson('/api/v1/earthquakes?source_type=dirasakan&min_magnitude=5.0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $autoFelt->id)
        ->assertJsonStructure(['data', 'meta' => ['last_synced_at']]);

    $this->getJson('/api/v1/earthquakes?source_type=invalid')
        ->assertUnprocessable()
        ->assertJsonPath('errors.source_type.0', 'Sumber gempa tidak valid. Gunakan: auto, terkini, atau dirasakan.');

    $this->getJson("/api/v1/earthquakes/{$autoFelt->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.verified_reports')
        ->assertJsonPath('data.verified_reports.0.reporter_name', 'Budi Santoso')
        ->assertJsonMissingPath('data.verified_reports.0.admin_note');
});

test('public weather-alerts handles active_only true/false/empty, filters by province, and validates in Indonesian', function () {
    SyncLog::create([
        'source' => SyncSource::BmkgNowcast,
        'triggered_by' => SyncTrigger::Artisan,
        'status' => SyncStatus::Success,
        'records_synced' => 2,
        'http_status' => 200,
        'duration_ms' => 95,
        'created_at' => now(),
    ]);

    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'active-jkt'),
        'title' => 'Hujan Lebat di Jakarta',
        'province' => 'DKI Jakarta',
        'description' => 'Kemayoran, Menteng',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/1.xml',
        'published_at' => now()->subMinutes(10),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'inactive-jkt'),
        'title' => 'Hujan Lebat di Jakarta Lama',
        'province' => 'DKI Jakarta',
        'description' => 'Gambir',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/2.xml',
        'published_at' => now()->subHours(5),
        'is_active' => false,
        'synced_at' => now()->subHours(5),
    ]);

    $this->getJson('/api/v1/weather-alerts?province=DKI+Jakarta')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/weather-alerts?active_only=true')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/weather-alerts?active_only=')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/weather-alerts?active_only=false')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/weather-alerts?active_only=0')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/weather-alerts?active_only=invalid')
        ->assertUnprocessable()
        ->assertJsonPath('errors.active_only.0', 'Parameter active_only harus bernilai true, false, 1, atau 0.');
});

test('public reports endpoint exposes only verified reports without private fields and validates filters in Indonesian', function () {
    $user = User::factory()->create([
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
    ]);

    CitizenReport::create([
        'user_id' => $user->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Kemayoran',
        'latitude' => -6.16,
        'longitude' => 106.84,
        'description' => 'Genangan 50 cm.',
        'status' => ReportStatus::Verified,
        'admin_note' => 'Catatan internal admin.',
        'verified_at' => now(),
    ]);

    CitizenReport::create([
        'user_id' => $user->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Gambir',
        'latitude' => -6.17,
        'longitude' => 106.82,
        'description' => 'Menunggu moderasi.',
        'status' => ReportStatus::Pending,
    ]);

    $this->getJson('/api/v1/reports?category=banjir')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reporter_name', 'Siti Aminah')
        ->assertJsonMissingPath('data.0.admin_note')
        ->assertJsonMissingPath('data.0.user_id')
        ->assertJsonMissing(['email' => 'siti@example.com']);

    $this->getJson('/api/v1/reports?category=tsunami')
        ->assertUnprocessable()
        ->assertJsonPath('errors.category.0', 'Kategori laporan tidak valid. Gunakan: gempa, banjir, angin_kencang, hujan_ekstrem, atau longsor.');
});

test('public weather endpoint returns normalized 200 payload, validates adm4 in Indonesian, and handles upstream 404 or 503', function () {
    Cache::flush();

    $this->getJson('/api/v1/weather/invalid-code')
        ->assertUnprocessable()
        ->assertJsonPath('errors.adm4.0', 'Format kode wilayah adm4 tidak valid. Gunakan format seperti 31.71.03.1001.');

    Http::fake([
        'https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=31.71.03.1001' => Http::response([
            'lokasi' => [
                'adm4' => '31.71.03.1001',
                'provinsi' => 'DKI Jakarta',
                'kotkab' => 'Kota Adm. Jakarta Pusat',
                'kecamatan' => 'Kemayoran',
                'desa' => 'Kemayoran',
                'lat' => -6.1647,
                'lon' => 106.8453,
                'timezone' => 'Asia/Jakarta',
            ],
            'data' => [
                [
                    'cuaca' => [
                        [
                            [
                                't' => 27,
                                'hu' => 82,
                                'ws' => 4.5,
                                'wd' => 'SE',
                                'tcc' => 70,
                                'tp' => 0.1,
                                'weather_desc' => 'Cerah Berawan',
                                'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/cerah berawan-pm.svg',
                                'utc_datetime' => now()->utc()->format('Y-m-d H:i:s'),
                                'local_datetime' => now()->format('Y-m-d H:i:s'),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
        'https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=99.99.99.9999' => Http::response([], 404),
        'https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4=32.73.09.1001' => Http::response([], 500),
    ]);

    $this->getJson('/api/v1/weather/31.71.03.1001')
        ->assertOk()
        ->assertJsonPath('data.location.adm4_code', '31.71.03.1001')
        ->assertJsonPath('data.current.temperature_c', 27)
        ->assertJsonPath('data.is_stale', false)
        ->assertJsonStructure(['data' => ['location', 'current', 'days', 'synced_at', 'is_stale']]);

    $this->getJson('/api/v1/weather/99.99.99.9999')->assertNotFound();
    $this->getJson('/api/v1/weather/32.73.09.1001')->assertStatus(503);
});
