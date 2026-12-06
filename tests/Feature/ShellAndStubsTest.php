<?php

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Enums\UserRole;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to login when visiting watched locations and create report stubs', function () {
    $this->get('/pantauan')->assertRedirect('/login');
    $this->get('/laporan/buat')->assertRedirect('/login');
});

test('authenticated users see Siagatara shell, BMKG footer, and forwarded query context on stubs', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    SyncLog::query()->create([
        'source' => SyncSource::BmkgGempa,
        'triggered_by' => SyncTrigger::System,
        'status' => SyncStatus::Success,
        'records_synced' => 15,
        'duration_ms' => 120,
        'synced_at' => now()->subMinutes(4),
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
        ->get('/laporan/buat?earthquake_id=42')
        ->assertOk()
        ->assertSee('Kirim Laporan Kondisi Warga')
        ->assertSee('#42')
        ->assertSee('Sumber data resmi:');
});

test('non-admin users receive 403 on admin dashboard while admins see Siagatara admin stub', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Panel Administrasi Siagatara')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG');
});
