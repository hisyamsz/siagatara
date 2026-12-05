<?php

use App\Enums\UserRole;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('watched-locations.index', absolute: false));
});

test('admins are redirected to admin dashboard on login', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $response = $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('admin.dashboard', absolute: false));
});

test('non-admin users receive 403 on admin dashboard', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->get('/admin/dashboard')
        ->assertForbidden();

    $this->actingAs($user)
        ->getJson('/admin/dashboard')
        ->assertForbidden()
        ->assertJsonPath('message', 'Akses ditolak. Halaman atau aksi ini hanya untuk Administrator.');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
