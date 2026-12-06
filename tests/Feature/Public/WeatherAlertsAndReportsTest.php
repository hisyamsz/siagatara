<?php

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\CitizenReport;
use App\Models\SyncLog;
use App\Models\User;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('weather alerts directory defaults to active alerts, supports all/inactive and province filters, and falls back on BMKG failure', function () {
    Http::fake([
        '*' => Http::response('Down', 500),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'alert-active-jabar'),
        'province' => 'Jawa Barat',
        'title' => 'Hujan Lebat Bandung',
        'description' => 'Waspada banjir bandang.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/10',
        'published_at' => now()->subMinutes(10),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'alert-active-jatim'),
        'province' => 'Jawa Timur',
        'title' => 'Angin Kencang Surabaya',
        'description' => 'Waspada angin kencang.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/11',
        'published_at' => now()->subMinutes(20),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'alert-inactive-bali'),
        'province' => 'Bali',
        'title' => 'Arsip Peringatan Denpasar',
        'description' => 'Sudah berakhir.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/12',
        'published_at' => now()->subDays(2),
        'is_active' => false,
        'synced_at' => now()->subDays(2),
    ]);

    // Default active-only
    $this->get('/peringatan-dini')
        ->assertOk()
        ->assertSee('Hujan Lebat Bandung')
        ->assertSee('Angin Kencang Surabaya')
        ->assertDontSee('Arsip Peringatan Denpasar')
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('.mmi.jpg');

    // Status = all + province narrowing
    $this->get('/peringatan-dini?status=all&province=Bali')
        ->assertOk()
        ->assertSee('Arsip Peringatan Denpasar')
        ->assertDontSee('Hujan Lebat Bandung');

    // Status = inactive
    $this->get('/peringatan-dini?status=inactive')
        ->assertOk()
        ->assertSee('Arsip Peringatan Denpasar')
        ->assertDontSee('Hujan Lebat Bandung');
});

test('citizen reports feed exposes only verified reports without admin_note, supports category/severity filters, and adapts CTA for guests vs users', function () {
    SyncLog::query()->create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Success,
        'records_synced' => 5,
        'duration_ms' => 100,
        'synced_at' => now(),
    ]);

    $user = User::factory()->create(['name' => 'Warga Saksi']);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'status' => ReportStatus::Verified,
        'location_name' => 'Kampung Melayu Terendam',
        'latitude' => -6.22,
        'longitude' => 106.86,
        'description' => 'Tinggi air 90 cm.',
        'admin_note' => 'PRIVATE_NOTE_VERIFIED',
        'verified_at' => now(),
    ]);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'category' => ReportCategory::Longsor,
        'severity' => ReportSeverity::Sedang,
        'status' => ReportStatus::Verified,
        'location_name' => 'Puncak Bogor Longsor',
        'latitude' => -6.70,
        'longitude' => 106.99,
        'description' => 'Material menutup sebagian jalan.',
        'admin_note' => 'PRIVATE_NOTE_LONGSOR',
        'verified_at' => now()->subHour(),
    ]);

    foreach ([ReportStatus::Pending, ReportStatus::Rejected, ReportStatus::Resolved] as $hiddenStatus) {
        CitizenReport::query()->create([
            'user_id' => $user->id,
            'category' => ReportCategory::Banjir,
            'severity' => ReportSeverity::Tinggi,
            'status' => $hiddenStatus,
            'location_name' => 'Tersembunyi '.$hiddenStatus->value,
            'latitude' => -6.10,
            'longitude' => 106.80,
            'description' => 'Tidak boleh tampil.',
            'admin_note' => 'PRIVATE_'.$hiddenStatus->value,
        ]);
    }

    // Guest sees verified reports only, no admin_note, and CTA pointing to login
    $this->get('/laporan')
        ->assertOk()
        ->assertSee('Kampung Melayu Terendam')
        ->assertSee('Puncak Bogor Longsor')
        ->assertSee('Kirim Laporan Kondisi')
        ->assertSee(route('login'))
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('Tersembunyi pending')
        ->assertDontSee('Tersembunyi rejected')
        ->assertDontSee('Tersembunyi resolved')
        ->assertDontSee('PRIVATE_NOTE_VERIFIED')
        ->assertDontSee('.mmi.jpg');

    // Category + severity filter
    $this->get('/laporan?category=banjir&severity=tinggi')
        ->assertOk()
        ->assertSee('Kampung Melayu Terendam')
        ->assertDontSee('Puncak Bogor Longsor');

    // Authenticated user sees CTA pointing to /laporan/buat
    $this->actingAs($user)
        ->get('/laporan')
        ->assertOk()
        ->assertSee(route('reports.create'));
});

test('weather alerts and citizen reports validate invalid filter parameters', function () {
    $this->get('/peringatan-dini?status=tidak-valid')
        ->assertSessionHasErrors(['status']);

    $this->get('/laporan?category=tidak-valid&severity=ekstrem')
        ->assertSessionHasErrors(['category', 'severity']);
});
