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
use Illuminate\Support\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

test('public stats summary endpoint returns safe zeroed defaults on empty database', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 7, 15, 0, 0, 'Asia/Jakarta'));

    $response = $this->getJson('/api/v1/stats/summary');

    $response->assertOk()
        ->assertJsonPath('data.kpis.total_earthquakes', 0)
        ->assertJsonPath('data.kpis.earthquakes_last_24h', 0)
        ->assertJsonPath('data.kpis.active_nowcast_alerts', 0)
        ->assertJsonPath('data.kpis.active_nowcast_provinces', 0)
        ->assertJsonPath('data.kpis.reports_pending', 0)
        ->assertJsonPath('data.kpis.reports_verified', 0)
        ->assertJsonPath('data.kpis.reports_rejected', 0)
        ->assertJsonPath('data.kpis.reports_resolved', 0)
        ->assertJsonPath('data.kpis.reports_total', 0)
        ->assertJsonPath('data.kpis.sync_total_count', 0)
        ->assertJsonPath('data.kpis.sync_success_count', 0)
        ->assertJsonPath('data.kpis.sync_failed_count', 0)
        ->assertJsonPath('data.kpis.sync_success_rate', 0)
        ->assertJsonCount(4, 'data.charts.magnitude_distribution')
        ->assertJsonCount(5, 'data.charts.reports_by_category')
        ->assertJsonCount(4, 'data.charts.reports_by_status')
        ->assertJsonPath('data.charts.daily_trend.days', 14)
        ->assertJsonCount(14, 'data.charts.daily_trend.series')
        ->assertJsonStructure([
            'data' => [
                'kpis',
                'charts' => [
                    'magnitude_distribution',
                    'reports_by_category',
                    'reports_by_status',
                    'daily_trend' => ['days', 'series'],
                ],
            ],
            'meta' => ['generated_at'],
        ]);

    expect((float) $response->json('data.kpis.sync_success_rate'))->toBe(0.0);
});

test('public stats summary computes accurate KPIs, distributions, 7 vs 14 day WIB trends, and leaks zero PII', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 7, 15, 0, 0, 'Asia/Jakarta'));
    $now = now('Asia/Jakarta');

    // Earthquakes across all 4 magnitude buckets and different times
    Earthquake::create([
        'event_hash' => hash('sha256', 'eq-1'),
        'occurred_at' => $now->copy()->subHours(2), // today WIB, within 24h
        'magnitude' => 3.5,
        'depth_km' => 10,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'region' => 'Jawa Barat',
        'source_type' => EarthquakeSource::Dirasakan,
        'synced_at' => $now,
    ]);
    Earthquake::create([
        'event_hash' => hash('sha256', 'eq-2'),
        'occurred_at' => $now->copy()->subHours(20), // yesterday WIB, within 24h
        'magnitude' => 4.5,
        'depth_km' => 15,
        'latitude' => -7.2,
        'longitude' => 107.8,
        'region' => 'Jawa Tengah',
        'source_type' => EarthquakeSource::Dirasakan,
        'synced_at' => $now,
    ]);
    Earthquake::create([
        'event_hash' => hash('sha256', 'eq-3'),
        'occurred_at' => $now->copy()->subDays(3),
        'magnitude' => 5.4,
        'depth_km' => 20,
        'latitude' => -8.2,
        'longitude' => 110.8,
        'region' => 'DI Yogyakarta',
        'source_type' => EarthquakeSource::Terkini,
        'synced_at' => $now,
    ]);
    Earthquake::create([
        'event_hash' => hash('sha256', 'eq-4'),
        'occurred_at' => $now->copy()->subDays(10),
        'magnitude' => 6.2,
        'depth_km' => 30,
        'latitude' => -9.2,
        'longitude' => 115.8,
        'region' => 'Bali',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => $now,
    ]);

    // Active vs inactive WeatherAlerts (2 active in 2 distinct provinces, 1 active duplicate province, 1 inactive)
    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'wa-1'),
        'title' => 'Hujan Lebat Jakarta 1',
        'province' => 'DKI Jakarta',
        'description' => 'Kemayoran',
        'source_url' => 'https://bmkg.go.id/1',
        'published_at' => $now->copy()->subHour(),
        'is_active' => true,
        'synced_at' => $now,
    ]);
    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'wa-2'),
        'title' => 'Hujan Lebat Jakarta 2',
        'province' => 'DKI Jakarta',
        'description' => 'Menteng',
        'source_url' => 'https://bmkg.go.id/2',
        'published_at' => $now->copy()->subHour(),
        'is_active' => true,
        'synced_at' => $now,
    ]);
    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'wa-3'),
        'title' => 'Angin Kencang Jabar',
        'province' => 'Jawa Barat',
        'description' => 'Bandung',
        'source_url' => 'https://bmkg.go.id/3',
        'published_at' => $now->copy()->subHour(),
        'is_active' => true,
        'synced_at' => $now,
    ]);
    WeatherAlert::create([
        'alert_hash' => hash('sha256', 'wa-4'),
        'title' => 'Lama',
        'province' => 'Banten',
        'description' => 'Serang',
        'source_url' => 'https://bmkg.go.id/4',
        'published_at' => $now->copy()->subDays(2),
        'is_active' => false,
        'synced_at' => $now,
    ]);

    // CitizenReports across statuses and categories
    $reporter = User::factory()->create([
        'name' => 'Rahasia Pelapor',
        'email' => 'rahasia-pii@example.com',
    ]);

    CitizenReport::forceCreate([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Kemayoran',
        'latitude' => -6.16,
        'longitude' => 106.84,
        'description' => 'Laporan gempa pending.',
        'status' => ReportStatus::Pending,
        'created_at' => $now->copy()->subHours(1),
    ]);
    CitizenReport::forceCreate([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Cawang',
        'latitude' => -6.25,
        'longitude' => 106.87,
        'description' => 'Laporan banjir terverifikasi.',
        'status' => ReportStatus::Verified,
        'verified_at' => $now,
        'created_at' => $now->copy()->subHours(3),
    ]);
    CitizenReport::forceCreate([
        'user_id' => $reporter->id,
        'category' => ReportCategory::AnginKencang,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Depok',
        'latitude' => -6.40,
        'longitude' => 106.82,
        'description' => 'Laporan angin ditolak.',
        'status' => ReportStatus::Rejected,
        'admin_note' => 'Duplikat laporan.',
        'verified_at' => $now,
        'created_at' => $now->copy()->subDays(2),
    ]);
    CitizenReport::forceCreate([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Longsor,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Bogor',
        'latitude' => -6.60,
        'longitude' => 106.80,
        'description' => 'Laporan longsor selesai.',
        'status' => ReportStatus::Resolved,
        'verified_at' => $now,
        'created_at' => $now->copy()->subDays(9),
    ]);

    // SyncLogs: 2 success, 1 failed => 66.7%
    SyncLog::create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::Admin,
        'status' => SyncStatus::Success,
        'records_synced' => 5,
        'http_status' => 200,
        'duration_ms' => 120,
        'created_at' => $now,
    ]);
    SyncLog::create([
        'source' => SyncSource::BmkgNowcast,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Success,
        'records_synced' => 3,
        'http_status' => 200,
        'duration_ms' => 100,
        'created_at' => $now,
    ]);
    SyncLog::create([
        'source' => SyncSource::BmkgNowcast,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Failed,
        'records_synced' => 0,
        'http_status' => 500,
        'duration_ms' => 450,
        'error_message' => 'Internal secret upstream trace',
        'created_at' => $now,
    ]);

    // Default 14 days
    $response = $this->getJson('/api/v1/stats/summary');
    $response->assertOk()
        ->assertJsonPath('data.kpis.total_earthquakes', 4)
        ->assertJsonPath('data.kpis.earthquakes_last_24h', 2)
        ->assertJsonPath('data.kpis.active_nowcast_alerts', 3)
        ->assertJsonPath('data.kpis.active_nowcast_provinces', 2)
        ->assertJsonPath('data.kpis.reports_pending', 1)
        ->assertJsonPath('data.kpis.reports_verified', 1)
        ->assertJsonPath('data.kpis.reports_rejected', 1)
        ->assertJsonPath('data.kpis.reports_resolved', 1)
        ->assertJsonPath('data.kpis.reports_total', 4)
        ->assertJsonPath('data.kpis.sync_total_count', 3)
        ->assertJsonPath('data.kpis.sync_success_count', 2)
        ->assertJsonPath('data.kpis.sync_failed_count', 1)
        ->assertJsonPath('data.kpis.sync_success_rate', 66.7)
        ->assertJsonPath('data.charts.magnitude_distribution.0.label', '< 4.0')
        ->assertJsonPath('data.charts.magnitude_distribution.0.count', 1)
        ->assertJsonPath('data.charts.magnitude_distribution.1.label', '4.0–4.9')
        ->assertJsonPath('data.charts.magnitude_distribution.1.count', 1)
        ->assertJsonPath('data.charts.magnitude_distribution.2.label', '5.0–5.9')
        ->assertJsonPath('data.charts.magnitude_distribution.2.count', 1)
        ->assertJsonPath('data.charts.magnitude_distribution.3.label', '≥ 6.0')
        ->assertJsonPath('data.charts.magnitude_distribution.3.count', 1)
        ->assertJsonCount(5, 'data.charts.reports_by_category')
        ->assertJsonPath('data.charts.reports_by_category.0.key', 'gempa')
        ->assertJsonPath('data.charts.reports_by_category.0.count', 1)
        ->assertJsonPath('data.charts.reports_by_category.0.percentage', 25)
        ->assertJsonPath('data.charts.reports_by_category.3.key', 'hujan_ekstrem')
        ->assertJsonPath('data.charts.reports_by_category.3.count', 0)
        ->assertJsonCount(4, 'data.charts.reports_by_status')
        ->assertJsonPath('data.charts.reports_by_status.0.key', 'pending')
        ->assertJsonPath('data.charts.reports_by_status.0.count', 1)
        ->assertJsonPath('data.charts.reports_by_status.0.percentage', 25)
        ->assertJsonPath('data.charts.daily_trend.days', 14)
        ->assertJsonCount(14, 'data.charts.daily_trend.series');

    $series14 = $response->json('data.charts.daily_trend.series');
    $todayPoint = collect($series14)->firstWhere('date', '2026-12-07');
    expect($todayPoint)->not->toBeNull()
        ->and($todayPoint['earthquakes_count'])->toBe(1)
        ->and($todayPoint['reports_count'])->toBe(2)
        ->and($todayPoint['verified_reports_count'])->toBe(1);

    // Ensure zero PII or raw sync error messages leaked
    $rawBody = $response->getContent();
    expect($rawBody)->not->toContain('rahasia-pii@example.com')
        ->and($rawBody)->not->toContain('Rahasia Pelapor')
        ->and($rawBody)->not->toContain('Internal secret upstream trace');

    // 7-day window
    $response7 = $this->getJson('/api/v1/stats/summary?days=7');
    $response7->assertOk()
        ->assertJsonPath('data.charts.daily_trend.days', 7)
        ->assertJsonCount(7, 'data.charts.daily_trend.series');
});

test('public stats summary rejects unsupported days parameter with localized 422 error', function () {
    $this->getJson('/api/v1/stats/summary?days=30')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['days']);

    $this->getJson('/api/v1/stats/summary?days=abc')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['days']);
});
