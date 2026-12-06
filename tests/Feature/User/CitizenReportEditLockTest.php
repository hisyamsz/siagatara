<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('owner can edit, update, and delete pending report without consuming creation rate limit', function () {
    $owner = User::factory()->create(['role' => UserRole::User]);

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'archived-eq'),
        'occurred_at' => now()->subDays(10),
        'magnitude' => 5.1,
        'depth_km' => 18,
        'latitude' => -7.5,
        'longitude' => 110.2,
        'region' => 'Yogyakarta Lama',
        'source_type' => EarthquakeSource::Dirasakan,
        'synced_at' => now()->subDays(10),
    ]);

    $report = CitizenReport::query()->create([
        'user_id' => $owner->id,
        'earthquake_id' => $earthquake->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Rendah,
        'location_name' => 'Lokasi Awal',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'description' => 'Getaran ringan terasa selama beberapa detik.',
        'status' => ReportStatus::Pending,
    ]);

    $this->actingAs($owner)
        ->get("/laporan-saya/{$report->id}/edit")
        ->assertOk()
        ->assertSee('Edit Laporan Kondisi')
        ->assertSee('Lokasi Awal')
        ->assertSee('Yogyakarta Lama');

    $this->actingAs($owner)
        ->put("/laporan-saya/{$report->id}", [
            'category' => ReportCategory::Gempa->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Lokasi Diperbarui',
            'latitude' => '-7.801000',
            'longitude' => '110.371000',
            'bmkg_reference' => 'earthquake:'.$earthquake->id,
            'description' => 'Dinding rumah retak ringan setelah getaran gempa susulan.',
        ])
        ->assertRedirect('/laporan-saya')
        ->assertSessionHas('status');

    $report->refresh();
    expect($report->location_name)->toBe('Lokasi Diperbarui')
        ->and($report->severity)->toBe(ReportSeverity::Sedang)
        ->and($report->earthquake_id)->toBe($earthquake->id);

    // Updating should not consume creation quota (still 5 / 5)
    $this->actingAs($owner)
        ->get('/laporan/buat')
        ->assertOk()
        ->assertSee('Kuota Laporan: 5 / 5 per Jam');

    $this->actingAs($owner)
        ->delete("/laporan-saya/{$report->id}")
        ->assertRedirect('/laporan-saya')
        ->assertSessionHas('status');

    expect(CitizenReport::query()->whereKey($report->id)->exists())->toBeFalse();
});

test('moderated reports (verified, rejected, resolved) and other users reports return 403 on edit, update, and delete', function (ReportStatus $status) {
    $owner = User::factory()->create(['role' => UserRole::User]);
    $otherUser = User::factory()->create(['role' => UserRole::User]);

    $report = CitizenReport::query()->create([
        'user_id' => $owner->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Tinggi,
        'location_name' => 'Kampung Melayu',
        'latitude' => -6.2245,
        'longitude' => 106.8667,
        'description' => 'Genangan air setinggi 80 cm di permukiman.',
        'status' => $status,
        'admin_note' => $status === ReportStatus::Pending ? null : 'Sudah ditindaklanjuti',
        'verified_at' => $status === ReportStatus::Pending ? null : now(),
    ]);

    $payload = [
        'category' => ReportCategory::Banjir->value,
        'severity' => ReportSeverity::Rendah->value,
        'location_name' => 'Diubah Paksa',
        'latitude' => '-6.200000',
        'longitude' => '106.800000',
        'description' => 'Percobaan perubahan tidak sah pada laporan.',
    ];

    if ($status === ReportStatus::Pending) {
        // Non-owner cannot touch pending report (even with invalid payload -> 403 before validation)
        $this->actingAs($otherUser)->get("/laporan-saya/{$report->id}/edit")->assertForbidden();
        $this->actingAs($otherUser)->put("/laporan-saya/{$report->id}", [])->assertForbidden();
        $this->actingAs($otherUser)->put("/laporan-saya/{$report->id}", $payload)->assertForbidden();
        $this->actingAs($otherUser)->delete("/laporan-saya/{$report->id}")->assertForbidden();
    } else {
        // Owner cannot touch moderated report (even with invalid payload -> 403 before validation)
        $this->actingAs($owner)->get("/laporan-saya/{$report->id}/edit")->assertForbidden();
        $this->actingAs($owner)->put("/laporan-saya/{$report->id}", [])->assertForbidden();
        $this->actingAs($owner)->put("/laporan-saya/{$report->id}", $payload)->assertForbidden();
        $this->actingAs($owner)->delete("/laporan-saya/{$report->id}")->assertForbidden();

        // /laporan-saya shows lock indicator instead of Edit/Hapus
        $this->actingAs($owner)
            ->get('/laporan-saya')
            ->assertOk()
            ->assertSee('Terkunci · Sudah Dimoderasi')
            ->assertDontSee("/laporan-saya/{$report->id}/edit");
    }

    expect(CitizenReport::query()->whereKey($report->id)->exists())->toBeTrue();
})->with([
    'pending owned by other user' => [ReportStatus::Pending],
    'verified' => [ReportStatus::Verified],
    'rejected' => [ReportStatus::Rejected],
    'resolved' => [ReportStatus::Resolved],
]);
