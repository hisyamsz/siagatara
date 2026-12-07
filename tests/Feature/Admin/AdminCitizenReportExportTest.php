<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\User;
use App\Models\WeatherAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login and non-admins receive 403 on CSV export', function () {
    $this->get('/admin/laporan/export-csv')
        ->assertRedirect('/login');

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/admin/laporan/export-csv')
        ->assertForbidden();
});

test('admin can stream UTF-8 BOM CSV export with Indonesian headers and newest-first rows', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Moderator Satu']);
    $reporter = User::factory()->create(['role' => UserRole::User, 'name' => 'Budi Santoso', 'email' => 'budi@example.com']);

    $earthquake = Earthquake::query()->create([
        'event_hash' => 'eq-export-1',
        'occurred_at' => now()->subHours(2),
        'magnitude' => 5.4,
        'depth_km' => 12,
        'latitude' => -7.25,
        'longitude' => 107.55,
        'region' => 'Kabupaten Bandung',
        'potential' => 'Tidak berpotensi tsunami',
        'source_type' => EarthquakeSource::Terkini,
        'synced_at' => now(),
    ]);

    $olderReport = CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'earthquake_id' => $earthquake->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Kecamatan Soreang',
        'latitude' => -7.0268,
        'longitude' => 107.5197,
        'description' => 'Getaran terasa cukup kuat selama 5 detik.',
        'status' => ReportStatus::Verified,
        'verified_by' => $admin->id,
        'admin_note' => 'Terkonfirmasi BMKG.',
        'verified_at' => now()->subMinutes(15),
        'created_at' => now()->subHours(1),
    ]);

    $newerReport = CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Dayeuhkolot',
        'latitude' => -6.9881,
        'longitude' => 107.6247,
        'description' => 'Genangan air setinggi 60 cm di jalan utama.',
        'status' => ReportStatus::Pending,
        'created_at' => now()->subMinutes(10),
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/laporan/export-csv');

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect((string) $response->headers->get('content-disposition'))
        ->toContain('attachment;')
        ->toContain('siagatara-laporan-warga-')
        ->toContain('.csv');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();

    $csvWithoutBom = substr($content, 3);
    $lines = preg_split("/\r\n|\n|\r/", trim($csvWithoutBom));
    expect($lines)->toHaveCount(3);

    $headers = str_getcsv($lines[0]);
    expect($headers)->toBe([
        'ID',
        'Waktu Lapor (WIB)',
        'Kategori',
        'Keparahan',
        'Status',
        'Lokasi Lapangan',
        'Latitude',
        'Longitude',
        'Deskripsi',
        'Pelapor',
        'Email Pelapor',
        'Tautan BMKG',
        'Catatan Admin',
        'Diverifikasi Oleh',
        'Waktu Moderasi (WIB)',
    ]);

    $firstRow = str_getcsv($lines[1]);
    $secondRow = str_getcsv($lines[2]);

    expect((int) $firstRow[0])->toBe($newerReport->id)
        ->and($firstRow[2])->toBe('Banjir')
        ->and($firstRow[4])->toBe('Menunggu Verifikasi')
        ->and($firstRow[5])->toBe('Dayeuhkolot');

    expect((int) $secondRow[0])->toBe($olderReport->id)
        ->and($secondRow[2])->toBe('Gempa Bumi')
        ->and($secondRow[4])->toBe('Terverifikasi')
        ->and($secondRow[11])->toContain('Gempa M5.4 - Kabupaten Bandung')
        ->and($secondRow[12])->toBe('Terkonfirmasi BMKG.')
        ->and($secondRow[13])->toBe('Moderator Satu');
});

test('CSV export filters by status and category and rejects invalid filter parameters', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $reporter = User::factory()->create(['role' => UserRole::User]);

    $alert = WeatherAlert::query()->create([
        'alert_hash' => 'alert-export-1',
        'title' => 'Peringatan Angin Kencang',
        'province' => 'Jawa Barat',
        'description' => 'Waspada angin kencang.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JBR.xml',
        'published_at' => now()->subHour(),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    $matching = CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'weather_alert_id' => $alert->id,
        'category' => ReportCategory::AnginKencang,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Cimahi Tengah',
        'latitude' => -6.8722,
        'longitude' => 107.5425,
        'description' => 'Atap rumah warga terangkat angin.',
        'status' => ReportStatus::Verified,
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::AnginKencang,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Lembang',
        'latitude' => -6.8117,
        'longitude' => 107.6175,
        'description' => 'Angin kencang di sekitar pasar.',
        'status' => ReportStatus::Pending,
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Rancaekek',
        'latitude' => -6.9600,
        'longitude' => 107.7600,
        'description' => 'Banjir ringan di permukiman.',
        'status' => ReportStatus::Verified,
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/laporan/export-csv?status=verified&category=angin_kencang');

    $response->assertOk();
    $csvWithoutBom = substr($response->streamedContent(), 3);
    $lines = preg_split("/\r\n|\n|\r/", trim($csvWithoutBom));

    expect($lines)->toHaveCount(2);
    $row = str_getcsv($lines[1]);
    expect((int) $row[0])->toBe($matching->id)
        ->and($row[5])->toBe('Cimahi Tengah')
        ->and($row[11])->toContain('Peringatan Dini - Peringatan Angin Kencang');

    $this->actingAs($admin)
        ->from('/admin/dashboard')
        ->get('/admin/laporan/export-csv?status=invalid_status')
        ->assertSessionHasErrors(['status']);

    $this->actingAs($admin)
        ->getJson('/admin/laporan/export-csv?category=invalid_category')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category']);
});

test('CSV export neutralizes formula injection prefixes on exported string cells', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $reporter = User::factory()->create([
        'role' => UserRole::User,
        'name' => '@maliciousUser',
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::Longsor,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => '=SUM(A1:A5)',
        'latitude' => -6.9175,
        'longitude' => 107.6191,
        'description' => '+cmd|"/C calc"!A0',
        'status' => ReportStatus::Rejected,
        'admin_note' => '-2+3+cmd',
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    CitizenReport::query()->create([
        'user_id' => $reporter->id,
        'category' => ReportCategory::HujanEkstrem,
        'severity' => ReportSeverity::Sedang,
        'location_name' => "\tTabbedLocation",
        'latitude' => -6.9000,
        'longitude' => 107.6000,
        'description' => "\rCarriageReturnPayload",
        'status' => ReportStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/laporan/export-csv');

    $response->assertOk();
    $csvWithoutBom = substr($response->streamedContent(), 3);
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $csvWithoutBom);
    rewind($stream);

    $rows = [];
    while (($parsedRow = fgetcsv($stream)) !== false) {
        $rows[] = $parsedRow;
    }
    fclose($stream);

    expect($rows)->toHaveCount(3);

    $tabRow = $rows[1];
    expect($tabRow[5])->toBe("'\tTabbedLocation")
        ->and($tabRow[8])->toBe("'\rCarriageReturnPayload");

    $formulaRow = $rows[2];
    expect($formulaRow[5])->toBe("'=SUM(A1:A5)")
        ->and($formulaRow[8])->toBe("'+cmd|\"/C calc\"!A0")
        ->and($formulaRow[9])->toBe("'@maliciousUser")
        ->and($formulaRow[12])->toBe("'-2+3+cmd")
        ->and($formulaRow[6])->toBe('-6.917500');
});

test('admin dashboard header displays Export CSV Laporan button wired to export route', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Export CSV Laporan')
        ->assertSee(route('admin.reports.export-csv'));
});
