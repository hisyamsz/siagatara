<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function fakeWorkingAdminDashboardBmkgFeeds(): void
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

test('guests are redirected to login when visiting admin dashboard', function () {
    $this->get('/admin/dashboard')->assertRedirect('/login');
});

test('non-admin users receive 403 on admin dashboard', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertForbidden();
});

test('admins see analytics dashboard with initial KPIs, chart mount points, sync button, and BMKG footer', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $reporter = User::factory()->create(['role' => UserRole::User]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'dash-eq-1'),
        'occurred_at' => now()->subHours(2),
        'magnitude' => 5.4,
        'depth_km' => 15,
        'latitude' => -7.25,
        'longitude' => 107.65,
        'region' => 'Kabupaten Bandung',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'dash-nowcast-1'),
        'title' => 'Hujan Lebat di Jawa Barat',
        'description' => 'Waspada hujan lebat.',
        'province' => 'Jawa Barat',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JBR1.xml',
        'published_at' => now()->subMinutes(20),
        'expires_at' => now()->addHours(2),
        'synced_at' => now(),
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'status' => ReportStatus::Pending,
        'location_name' => 'Cimahi Tengah',
        'latitude' => -6.87,
        'longitude' => 107.54,
        'description' => 'Getaran terasa cukup kuat selama beberapa detik.',
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'status' => ReportStatus::Verified,
        'location_name' => 'Dayeuhkolot',
        'latitude' => -6.99,
        'longitude' => 107.62,
        'description' => 'Genangan air setinggi lutut di jalan utama.',
        'verified_by' => $admin->id,
        'verified_at' => now()->subMinutes(10),
    ]);

    SyncLog::query()->create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Success,
        'records_synced' => 15,
        'http_status' => 200,
        'duration_ms' => 140,
        'created_at' => now()->subMinutes(5),
    ]);

    $response = $this->actingAs($admin)->get('/admin/dashboard');

    $response->assertOk()
        ->assertSee('Dashboard Analitik & Sinkronisasi BMKG', false)
        ->assertSee('Sync All BMKG')
        ->assertSee('Total Gempa Terarsip')
        ->assertSee('Peringatan Dini Aktif')
        ->assertSee('Laporan Pending / Terverifikasi')
        ->assertSee('Tingkat Sukses Sync BMKG')
        ->assertSee('100.0%')
        ->assertSee('Distribusi Magnitudo Gempa')
        ->assertSee('Proporsi Laporan Warga')
        ->assertSee('Tren Harian: Gempa BMKG vs Laporan Warga', false)
        ->assertSee('data-admin-dashboard', false)
        ->assertSee('data-chart="magnitude"', false)
        ->assertSee('data-chart="reports-doughnut"', false)
        ->assertSee('data-chart="daily-trend"', false)
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertDontSee('.mmi.jpg');
});

test('guests and non-admin users cannot trigger web admin sync', function () {
    $this->post('/admin/sync')->assertRedirect('/login');
    $this->postJson('/admin/sync')->assertUnauthorized();

    $user = User::factory()->create(['role' => UserRole::User]);
    $this->actingAs($user)
        ->postJson('/admin/sync')
        ->assertForbidden();
});

test('web admin sync validates source parameter in Indonesian', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->postJson('/admin/sync', ['source' => 'invalid'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['source']);
});

test('web admin sync returns structured JSON for full success', function () {
    Cache::flush();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    fakeWorkingAdminDashboardBmkgFeeds();

    $this->actingAs($admin)
        ->postJson('/admin/sync', ['source' => 'all'])
        ->assertOk()
        ->assertJsonPath('overall_status', 'success')
        ->assertJsonStructure([
            'overall_status',
            'message',
            'synced_at',
            'duration_ms',
            'logs' => [
                ['id', 'source', 'source_label', 'triggered_by', 'status', 'status_label', 'records_synced', 'http_status', 'duration_ms', 'error_message', 'created_at'],
            ],
        ]);

    expect(SyncLog::query()->where('triggered_by', SyncTrigger::Admin)->count())->toBe(2);
});

test('web admin sync returns partial status when one BMKG feed fails', function () {
    Cache::flush();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Http::fake([
        'https://data.bmkg.go.id/DataMKG/TEWS/*' => Http::response([
            'Infogempa' => ['gempa' => []],
        ], 200),
        'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('Upstream error', 500),
    ]);

    $this->actingAs($admin)
        ->postJson('/admin/sync', ['source' => 'all'])
        ->assertOk()
        ->assertJsonPath('overall_status', 'partial');
});

test('web admin sync returns failed status on upstream outage while preserving cached records', function () {
    Cache::flush();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'cached-eq-before-outage'),
        'occurred_at' => now()->subHour(),
        'magnitude' => 4.9,
        'depth_km' => 10,
        'latitude' => -7.5,
        'longitude' => 108.1,
        'region' => 'Tasikmalaya',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now()->subHour(),
    ]);

    Http::fake([
        'https://data.bmkg.go.id/DataMKG/TEWS/*' => Http::response('Service unavailable', 500),
        'https://www.bmkg.go.id/alerts/nowcast/id' => Http::response('Service unavailable', 500),
    ]);

    $this->actingAs($admin)
        ->postJson('/admin/sync', ['source' => 'all'])
        ->assertOk()
        ->assertJsonPath('overall_status', 'failed');

    expect(Earthquake::query()->count())->toBe(1);
});
