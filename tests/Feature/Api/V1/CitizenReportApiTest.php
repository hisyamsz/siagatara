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

test('unauthenticated caller receives 401 on POST /api/v1/reports', function () {
    $this->postJson('/api/v1/reports', [
        'category' => 'banjir',
        'severity' => 'tinggi',
        'location_name' => 'Jl. Sudirman',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'description' => 'Air menggenang setinggi lutut orang dewasa.',
    ])->assertUnauthorized();
});

test('authenticated user can submit a valid report via POST /api/v1/reports persisted as pending and hidden from public GET /api/v1/reports', function () {
    $user = User::factory()->create([
        'name' => 'Siti Rahmawati',
        'role' => UserRole::User,
    ]);
    $token = $user->createToken('mobile-app')->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/reports', [
        'category' => ReportCategory::Banjir->value,
        'severity' => ReportSeverity::Tinggi->value,
        'location_name' => 'Jl. Letjen Suprapto, Kemayoran',
        'latitude' => -6.162,
        'longitude' => 106.8475,
        'description' => 'Genangan air setinggi 60 cm menutup dua lajur jalan utama.',
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Laporan kondisi Anda berhasil dikirim dengan status Menunggu Verifikasi.')
        ->assertJsonPath('data.category', 'banjir')
        ->assertJsonPath('data.category_label', 'Banjir')
        ->assertJsonPath('data.severity', 'tinggi')
        ->assertJsonPath('data.severity_label', 'Tinggi')
        ->assertJsonPath('data.location_name', 'Jl. Letjen Suprapto, Kemayoran')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.reporter_name', 'Siti Rahmawati')
        ->assertJsonPath('data.earthquake_id', null)
        ->assertJsonPath('data.weather_alert_id', null);

    $report = CitizenReport::query()->where('user_id', $user->id)->firstOrFail();

    expect($report->status)->toBe(ReportStatus::Pending)
        ->and($report->latitude)->toBe(-6.162)
        ->and($report->longitude)->toBe(106.8475);

    $this->getJson('/api/v1/reports')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('POST /api/v1/reports validates mutually exclusive BMKG references and localized 422 errors without consuming hourly quota', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $token = $user->createToken('api-client')->plainTextToken;

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'api-eq-ref'),
        'occurred_at' => now()->subMinutes(20),
        'magnitude' => 5.4,
        'depth_km' => 10,
        'latitude' => -7.5,
        'longitude' => 107.8,
        'region' => 'Kabupaten Garut',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    $alert = WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'api-alert-ref'),
        'title' => 'Peringatan Dini Cuaca Jawa Barat',
        'province' => 'Jawa Barat',
        'description' => 'Hujan lebat disertai angin kencang.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JBR1.xml',
        'published_at' => now()->subMinutes(15),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    // 6 invalid requests must all return 422 and must NOT consume the 5/hour quota
    for ($i = 0; $i < 3; $i++) {
        $this->withToken($token)->postJson('/api/v1/reports', [
            'category' => ReportCategory::Gempa->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Alun-alun Garut',
            'latitude' => -7.2,
            'longitude' => 107.9,
            'description' => 'Getaran gempa terasa kuat di sekitar alun-alun.',
            'earthquake_id' => $earthquake->id,
            'weather_alert_id' => $alert->id,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.earthquake_id.0', 'Pilih maksimal satu tautan referensi BMKG (gempa atau peringatan dini cuaca).');

        $this->withToken($token)->postJson('/api/v1/reports', [
            'category' => 'tidak_valid',
            'severity' => 'ekstrem',
            'location_name' => 'Garut',
            'latitude' => 95,
            'longitude' => 107.9,
            'description' => 'Pendek',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.category.0', 'Kategori laporan tidak valid. Gunakan: gempa, banjir, angin_kencang, hujan_ekstrem, atau longsor.')
            ->assertJsonPath('errors.severity.0', 'Tingkat keparahan tidak valid. Gunakan: rendah, sedang, atau tinggi.')
            ->assertJsonPath('errors.latitude.0', 'Koordinat lintang harus berada di antara -90 hingga 90.')
            ->assertJsonPath('errors.description.0', 'Deskripsi kondisi lapangan minimal 10 karakter.');
    }

    // Valid submission after 6 failed validations still succeeds (quota intact)
    $this->withToken($token)->postJson('/api/v1/reports', [
        'category' => ReportCategory::Gempa->value,
        'severity' => ReportSeverity::Sedang->value,
        'location_name' => 'Alun-alun Garut',
        'latitude' => -7.2,
        'longitude' => 107.9,
        'description' => 'Getaran gempa terasa cukup kuat selama lima detik.',
        'earthquake_id' => $earthquake->id,
    ])->assertCreated()
        ->assertJsonPath('data.earthquake_id', $earthquake->id)
        ->assertJsonPath('data.weather_alert_id', null);
});

test('POST /api/v1/reports and web POST /laporan share the same 5-per-hour user rate limit', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $token = $user->createToken('api-client')->plainTextToken;

    // 3 valid submissions via web /laporan
    for ($i = 1; $i <= 3; $i++) {
        $this->actingAs($user)->post('/laporan', [
            'category' => ReportCategory::Banjir->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => "Lokasi Web {$i}",
            'latitude' => -6.2,
            'longitude' => 106.8,
            'description' => "Laporan web ke-{$i} dengan deskripsi yang cukup panjang.",
        ])->assertRedirect('/laporan-saya');
    }

    // 2 valid submissions via API POST /api/v1/reports (total = 5)
    for ($i = 1; $i <= 2; $i++) {
        $this->withToken($token)->postJson('/api/v1/reports', [
            'category' => ReportCategory::Banjir->value,
            'severity' => ReportSeverity::Tinggi->value,
            'location_name' => "Lokasi API {$i}",
            'latitude' => -6.21,
            'longitude' => 106.81,
            'description' => "Laporan API ke-{$i} dengan deskripsi yang cukup panjang.",
        ])->assertCreated();
    }

    // 6th combined submission via API must be rejected with 429 + Retry-After + rate-limit headers
    $rateLimitedResponse = $this->withToken($token)->postJson('/api/v1/reports', [
        'category' => ReportCategory::Banjir->value,
        'severity' => ReportSeverity::Tinggi->value,
        'location_name' => 'Lokasi API Ke-6',
        'latitude' => -6.22,
        'longitude' => 106.82,
        'description' => 'Laporan keenam dalam satu jam harus ditolak oleh rate limiter.',
    ]);

    $rateLimitedResponse->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertHeader('X-RateLimit-Limit', '5')
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertJsonPath('message', 'Batas maksimal 5 laporan kondisi per jam telah tercapai. Silakan tunggu sebelum mengirim laporan baru.');
});
