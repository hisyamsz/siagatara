<?php

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login and non-admins receive 403 on admin sync logs', function () {
    $this->get('/admin/sync-logs')->assertRedirect('/login');

    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/admin/sync-logs')
        ->assertForbidden();
});

test('admins can view sync logs page with active sidebar link and BMKG footer', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get('/admin/sync-logs')
        ->assertOk()
        ->assertSee('Log Sinkronisasi BMKG')
        ->assertSee(route('admin.sync-logs.index'), false)
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertSee('0.0%')
        ->assertSee('0 ms')
        ->assertSee('Belum Ada Catatan Log Sinkronisasi');
});

test('sync logs page renders summary strip metrics and newest-first audit rows', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $oldestLog = SyncLog::query()->create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Success,
        'records_synced' => 15,
        'http_status' => 200,
        'duration_ms' => 100,
        'error_message' => null,
        'created_at' => now()->subHours(2),
    ]);

    $middleLog = SyncLog::query()->create([
        'source' => SyncSource::BmkgNowcast,
        'triggered_by' => SyncTrigger::Admin,
        'status' => SyncStatus::Failed,
        'records_synced' => 0,
        'http_status' => 502,
        'duration_ms' => 500,
        'error_message' => 'BMKG gateway timeout',
        'created_at' => now()->subHour(),
    ]);

    $newestLog = SyncLog::query()->create([
        'source' => SyncSource::BmkgCuaca,
        'triggered_by' => SyncTrigger::User,
        'status' => SyncStatus::Success,
        'records_synced' => 24,
        'http_status' => 200,
        'duration_ms' => 300,
        'error_message' => null,
        'created_at' => now()->subMinutes(5),
    ]);

    $response = $this->actingAs($admin)
        ->get('/admin/sync-logs')
        ->assertOk()
        ->assertSee('66.7%')
        ->assertSee('300 ms')
        ->assertSee('BMKG gateway timeout')
        ->assertSeeInOrder([
            $newestLog->source->label(),
            $middleLog->source->label(),
            $oldestLog->source->label(),
        ]);

    $response->assertSee('Berhasil');
    $response->assertSee('Gagal');
    $response->assertSee('WIB');
});

test('sync logs page filters accurately by source, status, and triggered_by', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    SyncLog::query()->create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::Admin,
        'status' => SyncStatus::Success,
        'records_synced' => 15,
        'http_status' => 200,
        'duration_ms' => 120,
        'error_message' => null,
        'created_at' => now()->subMinutes(10),
    ]);

    SyncLog::query()->create([
        'source' => SyncSource::BmkgNowcast,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Failed,
        'records_synced' => 0,
        'http_status' => 500,
        'duration_ms' => 840,
        'error_message' => 'Upstream HTTP 500',
        'created_at' => now()->subMinutes(5),
    ]);

    $this->actingAs($admin)
        ->get('/admin/sync-logs?source=bmkg_nowcast&status=failed&triggered_by=system')
        ->assertOk()
        ->assertSee('Upstream HTTP 500')
        ->assertSee('BMKG Peringatan Dini')
        ->assertDontSee('120 ms');

    $this->actingAs($admin)
        ->get('/admin/sync-logs?source=bmkg_cuaca&status=failed')
        ->assertOk()
        ->assertSee('Belum Ada Catatan Log Sinkronisasi');
});

test('sync logs page rejects invalid filter values and preserves query string across pagination', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->from('/admin/sync-logs')
        ->get('/admin/sync-logs?source=invalid_source')
        ->assertSessionHasErrors(['source']);

    for ($i = 1; $i <= 25; $i++) {
        SyncLog::query()->create([
            'source' => SyncSource::BmkgGempa,
            'triggered_by' => SyncTrigger::Admin,
            'status' => SyncStatus::Success,
            'records_synced' => $i,
            'http_status' => 200,
            'duration_ms' => 100 + $i,
            'error_message' => null,
            'created_at' => now()->subMinutes(30 - $i),
        ]);
    }

    $page1 = $this->actingAs($admin)
        ->get('/admin/sync-logs?source=bmkg_gempa')
        ->assertOk();

    $page1->assertSee('source=bmkg_gempa&amp;page=2', false)
        ->assertSee('125 ms')
        ->assertDontSee('101 ms');

    $this->actingAs($admin)
        ->get('/admin/sync-logs?source=bmkg_gempa&page=2')
        ->assertOk()
        ->assertSee('101 ms')
        ->assertDontSee('125 ms');
});
