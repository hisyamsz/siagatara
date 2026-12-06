<?php

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected and non-admin users receive 403 on /admin/laporan and moderate endpoint', function () {
    $citizen = User::factory()->create(['role' => UserRole::User]);
    $report = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Kemayoran',
        'latitude' => -6.16,
        'longitude' => 106.84,
        'description' => 'Genangan air di jalan protokol.',
        'status' => ReportStatus::Pending,
    ]);

    $this->get('/admin/laporan')->assertRedirect('/login');
    $this->patch("/admin/laporan/{$report->id}/moderate", [])->assertRedirect('/login');

    $this->actingAs($citizen)->get('/admin/laporan')->assertForbidden();
    $this->actingAs($citizen)->patch("/admin/laporan/{$report->id}/moderate", [
        'status' => ReportStatus::Verified->value,
    ])->assertForbidden();
});

test('admin shell renders sidebar, pending badge, /docs/api link, and BMKG footer on dashboard and moderation queue', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Cianjur Kota',
        'latitude' => -6.82,
        'longitude' => 107.14,
        'description' => 'Dinding sekolah retak akibat guncangan kuat.',
        'status' => ReportStatus::Pending,
    ]);

    foreach (['/admin/dashboard', '/admin/laporan'] as $url) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Moderasi Laporan')
            ->assertSee('Log Sinkronisasi BMKG')
            ->assertDontSee('Sprint 4')
            ->assertSee('/docs/api')
            ->assertSee('Sumber data resmi:')
            ->assertSee('BMKG')
            ->assertDontSee('.mmi.jpg');
    }
});

test('admin can verify pending report, expose it on /laporan, and later mark it resolved', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    $report = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Bidara Cina Jatinegara',
        'latitude' => -6.23,
        'longitude' => 106.86,
        'description' => 'Air setinggi 70 cm merendam akses jalan warga.',
        'status' => ReportStatus::Pending,
    ]);

    // Pending -> Verified (admin_note optional)
    $this->actingAs($admin)
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Verified->value,
            'admin_note' => 'Terkonfirmasi petugas lapangan.',
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe(ReportStatus::Verified)
        ->and($report->verified_by)->toBe($admin->id)
        ->and($report->verified_at)->not->toBeNull()
        ->and($report->admin_note)->toBe('Terkonfirmasi petugas lapangan.');

    // Public /laporan shows verified report without leaking admin_note
    $this->get('/laporan')
        ->assertOk()
        ->assertSee('Bidara Cina Jatinegara')
        ->assertDontSee('Terkonfirmasi petugas lapangan.');

    // Verified -> Resolved
    $this->actingAs($admin)
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Resolved->value,
            'admin_note' => 'Genangan surut dan jalan kembali normal.',
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe(ReportStatus::Resolved)
        ->and($report->admin_note)->toBe('Genangan surut dan jalan kembali normal.');

    // Resolved report is removed from public /laporan and visible with note on /laporan-saya
    $this->get('/laporan')
        ->assertOk()
        ->assertDontSee('Bidara Cina Jatinegara');

    $this->actingAs($citizen)
        ->get('/laporan-saya')
        ->assertOk()
        ->assertSee('Selesai')
        ->assertSee('Genangan surut dan jalan kembali normal.');
});

test('rejecting a pending report requires admin_note and persists rejected status with audit fields', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    $report = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Longsor,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Lokasi Duplikat',
        'latitude' => -6.9,
        'longitude' => 107.5,
        'description' => 'Laporan contoh untuk uji penolakan.',
        'status' => ReportStatus::Pending,
    ]);

    // Missing admin_note -> validation failure
    $this->actingAs($admin)
        ->from('/admin/laporan')
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Rejected->value,
            'admin_note' => '',
        ])
        ->assertRedirect('/admin/laporan')
        ->assertSessionHasErrors('admin_note');

    // With admin_note -> succeeds
    $this->actingAs($admin)
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Rejected->value,
            'admin_note' => 'Duplikat laporan sebelumnya di lokasi yang sama.',
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe(ReportStatus::Rejected)
        ->and($report->verified_by)->toBe($admin->id)
        ->and($report->admin_note)->toBe('Duplikat laporan sebelumnya di lokasi yang sama.');
});

test('disallowed moderation state transitions are rejected with validation errors', function (ReportStatus $from, ReportStatus $to) {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    $report = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Lokasi Uji Transisi',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'description' => 'Laporan untuk uji matriks transisi moderasi.',
        'status' => $from,
    ]);

    $this->actingAs($admin)
        ->from('/admin/laporan')
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => $to->value,
            'admin_note' => 'Catatan uji transisi tidak sah.',
        ])
        ->assertRedirect('/admin/laporan')
        ->assertSessionHasErrors('status');

    expect($report->fresh()->status)->toBe($from);
})->with([
    'pending -> resolved' => [ReportStatus::Pending, ReportStatus::Resolved],
    'verified -> rejected' => [ReportStatus::Verified, ReportStatus::Rejected],
    'rejected -> verified' => [ReportStatus::Rejected, ReportStatus::Verified],
    'resolved -> verified' => [ReportStatus::Resolved, ReportStatus::Verified],
]);

test('status tabs filter reports accurately with per-status counts and ?report= selection', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    $pendingA = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Lokasi Pending Alpha',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'description' => 'Laporan pending pertama untuk uji filter tab.',
        'status' => ReportStatus::Pending,
    ]);

    $pendingB = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Lokasi Pending Beta',
        'latitude' => -6.21,
        'longitude' => 106.81,
        'description' => 'Laporan pending kedua untuk uji filter dan ?report=.',
        'status' => ReportStatus::Pending,
    ]);

    $verified = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Lokasi Verified Gamma',
        'latitude' => -6.22,
        'longitude' => 106.82,
        'description' => 'Laporan terverifikasi untuk uji tab verified.',
        'status' => ReportStatus::Verified,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    $rejected = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Longsor,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Lokasi Rejected Delta',
        'latitude' => -6.23,
        'longitude' => 106.83,
        'description' => 'Laporan ditolak untuk uji tab rejected.',
        'status' => ReportStatus::Rejected,
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'admin_note' => 'Data ganda.',
    ]);

    $resolved = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::AnginKencang,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Lokasi Resolved Epsilon',
        'latitude' => -6.24,
        'longitude' => 106.84,
        'description' => 'Laporan selesai untuk uji tab resolved.',
        'status' => ReportStatus::Resolved,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get("/admin/laporan?status=pending&report={$pendingB->id}")
        ->assertOk()
        ->assertViewHas('statusCounts', [
            'pending' => 2,
            'verified' => 1,
            'rejected' => 1,
            'resolved' => 1,
        ])
        ->assertViewHas('selectedReport', fn ($selected) => $selected?->id === $pendingB->id)
        ->assertSee('Moderasi Laporan')
        ->assertSee('Lokasi Pending Alpha')
        ->assertSee('Lokasi Pending Beta')
        ->assertDontSee('Lokasi Verified Gamma');

    $this->actingAs($admin)
        ->get("/admin/laporan?status=verified&report={$verified->id}")
        ->assertOk()
        ->assertSee('Lokasi Verified Gamma')
        ->assertDontSee('Lokasi Pending Alpha');

    $this->actingAs($admin)
        ->get("/admin/laporan?status=rejected&report={$rejected->id}")
        ->assertOk()
        ->assertSee('Lokasi Rejected Delta')
        ->assertDontSee('Lokasi Verified Gamma');

    $this->actingAs($admin)
        ->get("/admin/laporan?status=resolved&report={$resolved->id}")
        ->assertOk()
        ->assertSee('Lokasi Resolved Epsilon')
        ->assertDontSee('Lokasi Rejected Delta');
});

test('verifying and resolving succeed with empty optional admin_note', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['role' => UserRole::User]);

    $report = CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Lokasi Tanpa Catatan',
        'latitude' => -6.25,
        'longitude' => 106.85,
        'description' => 'Laporan untuk verifikasi dan penyelesaian tanpa catatan admin.',
        'status' => ReportStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Verified->value,
            'admin_note' => '',
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe(ReportStatus::Verified)
        ->and($report->admin_note)->toBeNull();

    $this->actingAs($admin)
        ->patch("/admin/laporan/{$report->id}/moderate", [
            'status' => ReportStatus::Resolved->value,
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe(ReportStatus::Resolved)
        ->and($report->admin_note)->toBeNull();
});
