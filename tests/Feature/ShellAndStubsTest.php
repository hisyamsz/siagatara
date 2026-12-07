<?php

use App\Enums\EarthquakeSource;
use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\Earthquake;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('guests are redirected to login when visiting watched locations and create report stubs', function () {
    $this->get('/pantauan')->assertRedirect('/login');
    $this->get('/laporan/buat')->assertRedirect('/login');
});

test('authenticated users see Siagatara shell, BMKG footer, and forwarded query context on watched locations and create report', function () {
    Http::fake();
    $user = User::factory()->create(['role' => UserRole::User]);

    foreach ([SyncSource::BmkgGempa, SyncSource::BmkgNowcast] as $source) {
        SyncLog::query()->create([
            'source' => $source,
            'triggered_by' => SyncTrigger::System,
            'status' => SyncStatus::Success,
            'records_synced' => 15,
            'duration_ms' => 120,
            'synced_at' => now()->subMinutes(4),
        ]);
    }

    $earthquake = Earthquake::query()->create([
        'event_hash' => hash('sha256', 'stub-eq-42'),
        'occurred_at' => now()->subMinutes(10),
        'magnitude' => 5.1,
        'depth_km' => 12,
        'latitude' => -7.1,
        'longitude' => 107.2,
        'region' => 'Garut Jawa Barat',
        'source_type' => EarthquakeSource::Auto,
        'synced_at' => now(),
    ]);

    $this->actingAs($user)
        ->get('/pantauan?adm4=31.71.03.1001')
        ->assertOk()
        ->assertSee('Wilayah Pantauan Pribadi')
        ->assertSee('31.71.03.1001')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertSee('wilayah.id')
        ->assertSee('Sync ')
        ->assertDontSee('/docs/api');

    $this->actingAs($user)
        ->get('/laporan/buat?earthquake_id='.$earthquake->id)
        ->assertOk()
        ->assertSee('Kirim Laporan Kondisi Warga')
        ->assertSee('Garut Jawa Barat')
        ->assertSee('Sumber data resmi:');
});

test('non-admin users receive 403 on admin dashboard while admins see Siagatara admin stub', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Dashboard Analitik & Sinkronisasi BMKG', false)
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG');
});
