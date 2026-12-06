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

test('guests are redirected to login on /laporan/buat and /laporan-saya', function () {
    $this->get('/laporan/buat')->assertRedirect('/login');
    $this->get('/laporan-saya')->assertRedirect('/login');
    $this->post('/laporan', [])->assertRedirect('/login');
});

test('create report view displays quota, zero file inputs, and earthquake_id context without auto-filling coordinates', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'eq-create-ctx'),
        'occurred_at' => now()->subHour(),
        'magnitude' => 5.6,
        'depth_km' => 12,
        'latitude' => -7.1234,
        'longitude' => 107.5678,
        'region' => 'Kabupaten Garut Jawa Barat',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->get('/laporan/buat?earthquake_id='.$earthquake->id)
        ->assertOk()
        ->assertSee('Kuota Laporan: 5 / 5 per Jam')
        ->assertSee('Tautan Gempa BMKG Terpilih')
        ->assertSee('Kabupaten Garut Jawa Barat')
        ->assertSee('Tanpa unggah foto')
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('type="file"', false);

    // Must not pre-fill latitude/longitude inputs with the offshore/reference epicenter
    expect($response->getContent())->not->toContain('value="-7.123400"')
        ->and($response->getContent())->not->toContain('value="107.567800"');
});

test('valid report submission stores pending report, hides from public /laporan, and shows on /laporan-saya', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $alert = WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'nowcast-ref'),
        'title' => 'Peringatan Dini Cuaca DKI Jakarta',
        'province' => 'DKI Jakarta',
        'description' => 'Hujan lebat di Jakarta Pusat.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/JKT1.xml',
        'published_at' => now()->subMinutes(10),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    $this->actingAs($user)
        ->post('/laporan', [
            'category' => ReportCategory::Banjir->value,
            'severity' => ReportSeverity::Tinggi->value,
            'location_name' => 'Jl. Letjen Suprapto, Kemayoran',
            'latitude' => '-6.162000',
            'longitude' => '106.847500',
            'bmkg_reference' => 'weather_alert:'.$alert->id,
            'description' => 'Genangan air setinggi 60 cm menutup dua lajur jalan utama.',
        ])
        ->assertRedirect('/laporan-saya')
        ->assertSessionHas('status');

    $report = CitizenReport::query()->where('user_id', $user->id)->firstOrFail();

    expect($report->status)->toBe(ReportStatus::Pending)
        ->and($report->weather_alert_id)->toBe($alert->id)
        ->and($report->earthquake_id)->toBeNull();

    // Hidden on public /laporan while pending
    $this->get('/laporan')
        ->assertOk()
        ->assertDontSee('Jl. Letjen Suprapto, Kemayoran');

    // Visible on /laporan-saya with remaining quota decremented to 4 / 5
    $this->actingAs($user)
        ->get('/laporan-saya')
        ->assertOk()
        ->assertSee('Menunggu Verifikasi')
        ->assertSee('Jl. Letjen Suprapto, Kemayoran')
        ->assertSee('Kuota Laporan: 4 / 5 per Jam');
});

test('my-reports displays admin_note to owner while public /laporan hides admin_note', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    CitizenReport::query()->create([
        'user_id' => $user->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Cawang Kompor',
        'latitude' => -6.24,
        'longitude' => 106.86,
        'description' => 'Air meluap ke jalan arteri setelah hujan deras.',
        'status' => ReportStatus::Verified,
        'admin_note' => 'Catatan Internal Terkonfirmasi BPBD',
        'verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->get('/laporan-saya')
        ->assertOk()
        ->assertSee('Cawang Kompor')
        ->assertSee('Catatan Internal Terkonfirmasi BPBD');

    $this->get('/laporan')
        ->assertOk()
        ->assertSee('Cawang Kompor')
        ->assertDontSee('Catatan Internal Terkonfirmasi BPBD');
});

test('validation failures do not decrement hourly quota and 6th valid submission returns 429', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    // 3 invalid submissions (missing coordinates / short description)
    foreach (range(1, 3) as $attempt) {
        $this->actingAs($user)
            ->from('/laporan/buat')
            ->post('/laporan', [
                'category' => ReportCategory::Gempa->value,
                'severity' => ReportSeverity::Rendah->value,
                'location_name' => 'Lokasi Salah',
                'description' => 'Pendek',
            ])
            ->assertRedirect('/laporan/buat')
            ->assertSessionHasErrors(['latitude', 'longitude', 'description']);
    }

    // Quota must still be 5 / 5
    $this->actingAs($user)
        ->get('/laporan/buat')
        ->assertOk()
        ->assertSee('Kuota Laporan: 5 / 5 per Jam');

    // Submit 5 valid reports
    foreach (range(1, 5) as $index) {
        $this->actingAs($user)
            ->post('/laporan', [
                'category' => ReportCategory::Banjir->value,
                'severity' => ReportSeverity::Sedang->value,
                'location_name' => "Lokasi Valid {$index}",
                'latitude' => '-6.200000',
                'longitude' => '106.800000',
                'description' => "Laporan kondisi lapangan valid ke-{$index} untuk verifikasi.",
            ])
            ->assertRedirect('/laporan-saya');
    }

    // 6th valid submission within 1 hour returns branded HTTP 429
    $this->actingAs($user)
        ->post('/laporan', [
            'category' => ReportCategory::Banjir->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Lokasi Keenam',
            'latitude' => '-6.200000',
            'longitude' => '106.800000',
            'description' => 'Laporan keenam yang seharusnya terkena batas kuota per jam.',
        ])
        ->assertStatus(429)
        ->assertSee('Batas Pengiriman Laporan Per Jam Tercapai');
});

test('rejects malformed bmkg_reference and conflicting direct BMKG reference inputs', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'eq-edge-ref-1'),
        'source_type' => EarthquakeSource::Auto,
        'occurred_at' => now()->subMinutes(10),
        'magnitude' => 5.1,
        'depth_km' => 10,
        'latitude' => -6.5,
        'longitude' => 106.5,
        'region' => 'Wilayah Uji Gempa',
        'synced_at' => now(),
    ]);

    $alert = WeatherAlert::query()->create([
        'alert_hash' => hash('sha256', 'cap-edge-ref-1'),
        'title' => 'Peringatan Uji',
        'province' => 'DKI Jakarta',
        'description' => 'Hujan lebat.',
        'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/TEST1.xml',
        'published_at' => now()->subMinutes(15),
        'expires_at' => now()->addHours(2),
        'is_active' => true,
        'synced_at' => now(),
    ]);

    // Malformed empty ID after colon
    $this->actingAs($user)
        ->from('/laporan/buat')
        ->post('/laporan', [
            'category' => ReportCategory::Gempa->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Lokasi Ref Kosong',
            'latitude' => '-6.200000',
            'longitude' => '106.800000',
            'description' => 'Laporan uji referensi BMKG dengan ID kosong.',
            'bmkg_reference' => 'earthquake:',
        ])
        ->assertRedirect('/laporan/buat')
        ->assertSessionHasErrors('bmkg_reference');

    // Unrecognized prefix
    $this->actingAs($user)
        ->from('/laporan/buat')
        ->post('/laporan', [
            'category' => ReportCategory::Gempa->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Lokasi Ref Asing',
            'latitude' => '-6.200000',
            'longitude' => '106.800000',
            'description' => 'Laporan uji referensi BMKG dengan prefiks tidak dikenal.',
            'bmkg_reference' => 'unknown:123',
        ])
        ->assertRedirect('/laporan/buat')
        ->assertSessionHasErrors('bmkg_reference');

    // Conflicting bmkg_reference + direct weather_alert_id triggers exclusivity error
    $this->actingAs($user)
        ->from('/laporan/buat')
        ->post('/laporan', [
            'category' => ReportCategory::Gempa->value,
            'severity' => ReportSeverity::Sedang->value,
            'location_name' => 'Lokasi Konflik Referensi',
            'latitude' => '-6.200000',
            'longitude' => '106.800000',
            'description' => 'Laporan uji konflik antara bmkg_reference dan weather_alert_id.',
            'bmkg_reference' => "earthquake:{$earthquake->id}",
            'weather_alert_id' => $alert->id,
        ])
        ->assertRedirect('/laporan/buat')
        ->assertSessionHasErrors('bmkg_reference');
});
