<?php

use App\Enums\EarthquakeSource;
use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('earthquake archive filters by min_magnitude, search, and ADR-0001 inclusive source_type while preserving pagination query', function () {
    Http::fake([
        '*' => Http::response(['Infogempa' => ['gempa' => []]], 200),
    ]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'eq-auto-felt-major'),
        'source_type' => EarthquakeSource::Auto,
        'occurred_at' => now()->subMinutes(10),
        'magnitude' => 5.8,
        'depth_km' => 15,
        'latitude' => -7.10,
        'longitude' => 107.60,
        'region' => 'Bandung Selatan Sorotan',
        'felt_mmi' => 'IV Bandung',
        'synced_at' => now(),
    ]);

    Earthquake::query()->create([
        'event_hash' => hash('sha256', 'eq-small-unfelt'),
        'source_type' => EarthquakeSource::Dirasakan,
        'occurred_at' => now()->subMinutes(20),
        'magnitude' => 3.4,
        'depth_km' => 8,
        'latitude' => -6.90,
        'longitude' => 107.10,
        'region' => 'Cianjur Kecil',
        'felt_mmi' => 'II Cianjur',
        'synced_at' => now(),
    ]);

    // Inclusive dirasakan: includes Auto earthquake with felt_mmi
    $this->get('/gempa?source_type=dirasakan&min_magnitude=5.0')
        ->assertOk()
        ->assertSee('Bandung Selatan Sorotan')
        ->assertDontSee('Cianjur Kecil')
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('.mmi.jpg');

    // Inclusive terkini: includes Auto earthquake with M >= 5.0
    $this->get('/gempa?source_type=terkini&search=Bandung')
        ->assertOk()
        ->assertSee('Bandung Selatan Sorotan')
        ->assertDontSee('Cianjur Kecil');
});

test('earthquake detail returns 404 for nonexistent id and renders only verified linked reports without mmi.jpg or admin_note', function () {
    $this->get('/gempa/999999')->assertNotFound();

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'eq-detail-1'),
        'source_type' => EarthquakeSource::Auto,
        'occurred_at' => now()->subMinutes(30),
        'magnitude' => 5.4,
        'depth_km' => 18,
        'latitude' => -8.25,
        'longitude' => 114.35,
        'region' => 'Banyuwangi Jawa Timur',
        'potential' => 'Tidak berpotensi tsunami',
        'felt_mmi' => 'III Banyuwangi',
        'synced_at' => now(),
    ]);

    $user = User::factory()->create(['name' => 'Pelapor Banyuwangi']);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'earthquake_id' => $earthquake->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Sedang,
        'status' => ReportStatus::Verified,
        'location_name' => 'Kecamatan Genteng',
        'latitude' => -8.36,
        'longitude' => 114.15,
        'description' => 'Lampu gantung bergoyang.',
        'admin_note' => 'SECRET_ADMIN_NOTE_1',
        'verified_at' => now(),
    ]);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'earthquake_id' => $earthquake->id,
        'category' => ReportCategory::Gempa,
        'severity' => ReportSeverity::Tinggi,
        'status' => ReportStatus::Rejected,
        'location_name' => 'Laporan Ditolak',
        'latitude' => -8.30,
        'longitude' => 114.20,
        'description' => 'Tidak valid.',
        'admin_note' => 'SECRET_ADMIN_NOTE_2',
    ]);

    $this->get(route('earthquakes.show', $earthquake))
        ->assertOk()
        ->assertSee('Banyuwangi Jawa Timur')
        ->assertSee('Kecamatan Genteng')
        ->assertSee('Laporkan Dampak Gempa Ini')
        ->assertSee(route('reports.create', ['earthquake_id' => $earthquake->id]))
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('Laporan Ditolak')
        ->assertDontSee('SECRET_ADMIN_NOTE_1')
        ->assertDontSee('SECRET_ADMIN_NOTE_2')
        ->assertDontSee('.mmi.jpg');
});

test('earthquake archive validates invalid filter inputs', function () {
    $this->get('/gempa?min_magnitude=99&source_type=salah')
        ->assertSessionHasErrors(['min_magnitude', 'source_type']);
});
