<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('guest can access scramble api docs and openapi schema includes version 1.0.0 and bmkg attribution', function () {
    $this->get('/docs/api')
        ->assertOk();

    $response = $this->getJson('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('info.version', '1.0.0');

    expect($response->json('info.description'))
        ->toContain('Badan Meteorologi, Klimatologi, dan Geofisika (BMKG)');
});

test('api login issues usable bearer token with custom and default device_name', function () {
    $user = User::factory()->create([
        'name' => 'Rina Kusuma',
        'email' => 'rina@example.com',
        'password' => Hash::make('rahasia123'),
        'role' => UserRole::User,
    ]);

    $defaultResponse = $this->postJson('/api/v1/auth/login', [
        'email' => 'rina@example.com',
        'password' => 'rahasia123',
    ])
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('device_name', 'api-client')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.name', 'Rina Kusuma')
        ->assertJsonPath('user.email', 'rina@example.com')
        ->assertJsonPath('user.role', 'user')
        ->assertJsonStructure(['token', 'token_type', 'device_name', 'user' => ['id', 'name', 'email', 'role']]);

    $customResponse = $this->postJson('/api/v1/auth/login', [
        'email' => 'rina@example.com',
        'password' => 'rahasia123',
        'device_name' => 'cli-monitor',
    ])
        ->assertOk()
        ->assertJsonPath('device_name', 'cli-monitor');

    $token = $customResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'rina@example.com');

    expect($defaultResponse->json('token'))->not->toBeEmpty();
});

test('api login rejects invalid payloads and invalid credentials in indonesian without issuing a token', function () {
    $user = User::factory()->create([
        'email' => 'andi@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'bukan-email',
        'device_name' => str_repeat('a', 101),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Format alamat email tidak valid.')
        ->assertJsonPath('errors.password.0', 'Kata sandi wajib diisi.')
        ->assertJsonPath('errors.device_name.0', 'Nama perangkat maksimal 100 karakter.');

    $this->postJson('/api/v1/auth/login', [
        'email' => 'andi@example.com',
        'password' => 'salah-total',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Email atau kata sandi tidak sesuai dengan catatan kami.');

    expect($user->tokens()->count())->toBe(0);
});

test('api login throttles after 5 failed attempts with 429 and retry-after header and clears on success', function () {
    $user = User::factory()->create([
        'email' => 'throttle@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'throttle@example.com',
            'password' => 'salah',
        ])->assertUnprocessable();
    }

    $throttled = $this->postJson('/api/v1/auth/login', [
        'email' => 'throttle@example.com',
        'password' => 'rahasia123',
    ])
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    expect($throttled->json('message'))->toContain('Terlalu banyak percobaan masuk');

    // Different email from same IP is not blocked
    $otherUser = User::factory()->create([
        'email' => 'other@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    // 4 failed attempts then 1 successful attempt clears the counter
    for ($attempt = 0; $attempt < 4; $attempt++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'other@example.com',
            'password' => 'salah',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => 'other@example.com',
        'password' => 'rahasia123',
    ])->assertOk();

    // After success, another failed attempt starts fresh (422, not 429)
    $this->postJson('/api/v1/auth/login', [
        'email' => 'other@example.com',
        'password' => 'salah',
    ])->assertUnprocessable();
});

test('api login prunes oldest active tokens when user reaches 10-token cap', function () {
    $user = User::factory()->create([
        'email' => 'quota@example.com',
        'password' => Hash::make('rahasia123'),
    ]);

    $oldestToken = null;
    $secondToken = null;

    for ($i = 1; $i <= 10; $i++) {
        $created = $user->createToken("device-{$i}");
        $created->accessToken->forceFill([
            'created_at' => now()->subMinutes(20 - $i),
        ])->save();

        if ($i === 1) {
            $oldestToken = $created->plainTextToken;
        }
        if ($i === 2) {
            $secondToken = $created->plainTextToken;
        }
    }

    expect($user->tokens()->count())->toBe(10);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'quota@example.com',
        'password' => 'rahasia123',
        'device_name' => 'device-11',
    ])->assertOk();

    expect($user->tokens()->count())->toBe(10);
    expect($user->tokens()->where('name', 'device-1')->exists())->toBeFalse();
    expect($user->tokens()->where('name', 'device-11')->exists())->toBeTrue();

    // Oldest token is revoked; second token and new token remain usable
    $this->withToken($oldestToken)->getJson('/api/user')->assertUnauthorized();
    $this->withToken($secondToken)->getJson('/api/user')->assertOk();
    $this->withToken($response->json('token'))->getJson('/api/user')->assertOk();
});

test('api logout requires authentication and revokes only the active bearer token', function () {
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();

    $user = User::factory()->create();
    $tokenA = $user->createToken('client-a')->plainTextToken;
    $tokenB = $user->createToken('client-b')->plainTextToken;

    $logoutResponse = $this->withToken($tokenA)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    expect($logoutResponse->json('message'))->not->toBeEmpty();

    // Token A is revoked, Token B remains active
    $this->app['auth']->forgetGuards();
    $this->withToken($tokenA)->getJson('/api/user')->assertUnauthorized();

    $this->app['auth']->forgetGuards();
    $this->withToken($tokenB)->getJson('/api/user')->assertOk();
});

test('openapi schema exposes bearer security scheme and autentikasi tag for auth endpoints', function () {
    $schema = $this->getJson('/docs/api.json')
        ->assertOk()
        ->json();

    expect($schema['components']['securitySchemes'] ?? [])->not->toBeEmpty();

    $loginOp = $schema['paths']['/auth/login']['post'] ?? null;
    $logoutOp = $schema['paths']['/auth/logout']['post'] ?? null;

    expect($loginOp)->not->toBeNull();
    expect($logoutOp)->not->toBeNull();
    expect($loginOp['tags'] ?? [])->toContain('Autentikasi');
    expect($logoutOp['tags'] ?? [])->toContain('Autentikasi');
    expect($loginOp['security'] ?? null)->toBe([]);
    expect(array_key_exists('security', $logoutOp) ? $logoutOp['security'] : ($schema['security'] ?? []))->not->toBeEmpty();
});
