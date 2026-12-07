<?php

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\User;
use App\Models\WatchedLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected and non-admin users receive 403 on /admin/users and role update endpoint', function () {
    $citizen = User::factory()->create(['role' => UserRole::User]);
    $targetUser = User::factory()->create(['role' => UserRole::User]);

    $this->get('/admin/users')->assertRedirect('/login');
    $this->patch("/admin/users/{$targetUser->id}/role", [
        'role' => UserRole::Admin->value,
    ])->assertRedirect('/login');

    $this->actingAs($citizen)->get('/admin/users')->assertForbidden();
    $this->actingAs($citizen)->patch("/admin/users/{$targetUser->id}/role", [
        'role' => UserRole::Admin->value,
    ])->assertForbidden();
});

test('admin users page renders sidebar link, BMKG footer, user activity counts, and self-account indicator', function () {
    $admin = User::factory()->create([
        'name' => 'Admin Utama',
        'email' => 'admin.utama@siagatara.test',
        'role' => UserRole::Admin,
    ]);

    $citizen = User::factory()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi@siagatara.test',
        'role' => UserRole::User,
    ]);

    WatchedLocation::query()->create([
        'user_id' => $citizen->id,
        'adm4_code' => '31.71.03.1001',
        'label' => 'Gambir, Jakarta Pusat',
        'province' => 'DKI Jakarta',
        'regency' => 'Kota Adm. Jakarta Pusat',
        'district' => 'Gambir',
        'village' => 'Gambir',
        'latitude' => -6.1754,
        'longitude' => 106.8272,
    ]);

    WatchedLocation::query()->create([
        'user_id' => $citizen->id,
        'adm4_code' => '32.73.05.1001',
        'label' => 'Coblong, Bandung',
        'province' => 'Jawa Barat',
        'regency' => 'Kota Bandung',
        'district' => 'Coblong',
        'village' => 'Lebakgede',
        'latitude' => -6.8915,
        'longitude' => 107.6107,
    ]);

    CitizenReport::query()->create([
        'user_id' => $citizen->id,
        'category' => ReportCategory::Banjir,
        'severity' => ReportSeverity::Sedang,
        'location_name' => 'Gambir',
        'latitude' => -6.1754,
        'longitude' => 106.8272,
        'description' => 'Genangan air di jalan raya.',
        'status' => ReportStatus::Pending,
    ]);

    $response = $this->actingAs($admin)->get('/admin/users');

    $response->assertOk()
        ->assertSee('Kelola Pengguna & Role')
        ->assertSee(route('admin.users.index'), false)
        ->assertSee('Admin Utama')
        ->assertSee('admin.utama@siagatara.test')
        ->assertSee('Akun Anda')
        ->assertSee('Budi Santoso')
        ->assertSee('budi@siagatara.test')
        ->assertSee('Administrator')
        ->assertSee('Pengguna')
        ->assertSee('2 / 5 Pantauan')
        ->assertSee('1 Laporan')
        ->assertSee('Jadikan Admin')
        ->assertSee('WIB')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertDontSee('.mmi.jpg');
});

test('admin users index supports search by name or email, role filter, and pagination preserving query string', function () {
    $admin = User::factory()->create([
        'name' => 'Admin Utama',
        'email' => 'admin@siagatara.test',
        'role' => UserRole::Admin,
    ]);

    User::factory()->create([
        'name' => 'Siti Rahmawati',
        'email' => 'siti.rahma@example.id',
        'role' => UserRole::User,
    ]);

    User::factory()->create([
        'name' => 'Agus Pratama',
        'email' => 'agus@example.id',
        'role' => UserRole::Admin,
    ]);

    // Search by partial name (case-insensitive)
    $this->actingAs($admin)
        ->get('/admin/users?search=siti')
        ->assertOk()
        ->assertSee('Siti Rahmawati')
        ->assertDontSee('Agus Pratama');

    // Search by partial email
    $this->actingAs($admin)
        ->get('/admin/users?search=agus@example')
        ->assertOk()
        ->assertSee('Agus Pratama')
        ->assertDontSee('Siti Rahmawati');

    // Filter by role=admin
    $this->actingAs($admin)
        ->get('/admin/users?role=admin')
        ->assertOk()
        ->assertSee('Admin Utama')
        ->assertSee('Agus Pratama')
        ->assertDontSee('Siti Rahmawati');

    // Pagination at 15 per page with query string preserved
    User::factory()->count(16)->create(['role' => UserRole::User]);

    $this->actingAs($admin)
        ->get('/admin/users?role=user&page=2')
        ->assertOk()
        ->assertSee('role=user', false);
});

test('admin can promote user to admin and demote another admin to user with immediate effect', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $citizen = User::factory()->create(['name' => 'Rina Wijaya', 'role' => UserRole::User]);
    $otherAdmin = User::factory()->create(['name' => 'Dedi Kusuma', 'role' => UserRole::Admin]);

    // Before promotion: citizen gets 403 on /admin/dashboard
    $this->actingAs($citizen)->get('/admin/dashboard')->assertForbidden();

    // Promote user -> admin
    $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$citizen->id}/role", [
            'role' => UserRole::Admin->value,
        ])
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status');

    expect($citizen->fresh()->role)->toBe(UserRole::Admin);

    // Immediate effect on target user's next request
    $this->actingAs($citizen->fresh())->get('/admin/dashboard')->assertOk();

    // Demote another admin -> user
    $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$otherAdmin->id}/role", [
            'role' => UserRole::User->value,
        ])
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status');

    expect($otherAdmin->fresh()->role)->toBe(UserRole::User);

    // Immediate revocation on target user's next request
    $this->actingAs($otherAdmin->fresh())->get('/admin/dashboard')->assertForbidden();

    // Invalid role value is rejected with validation error
    $this->actingAs($admin)
        ->from('/admin/users')
        ->patch("/admin/users/{$citizen->id}/role", [
            'role' => 'superadmin',
        ])
        ->assertSessionHasErrors('role');
});

test('anti-self-demotion guard rejects direct role change on self with 403 and preserves admin role', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->patch("/admin/users/{$admin->id}/role", [
            'role' => UserRole::User->value,
        ])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe(UserRole::Admin);

    $this->actingAs($admin)
        ->patch("/admin/users/{$admin->id}/role", [
            'role' => UserRole::Admin->value,
        ])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe(UserRole::Admin);
});
