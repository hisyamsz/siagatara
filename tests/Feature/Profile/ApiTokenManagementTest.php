<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

test('guests are redirected to login on /profile/api-tokens', function () {
    $this->get('/profile/api-tokens')->assertRedirect('/login');
    $this->post('/profile/api-tokens', ['name' => 'Test'])->assertRedirect('/login');
});

test('user can create a Sanctum token, see plainTextToken once, see /docs/api link and BMKG footer', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->actingAs($user)
        ->followingRedirects()
        ->post('/profile/api-tokens', [
            'name' => 'Skrip Monitoring BMKG',
        ])
        ->assertOk()
        ->assertSee('Token Baru Berhasil Dibuat: Skrip Monitoring BMKG')
        ->assertSee('Authorization: Bearer ')
        ->assertSee('/docs/api')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG');

    $tokenRecord = PersonalAccessToken::query()->where('tokenable_id', $user->id)->firstOrFail();
    expect($tokenRecord->name)->toBe('Skrip Monitoring BMKG');

    // Subsequent reload never re-exposes the one-time plain-text token banner
    $this->actingAs($user)
        ->get('/profile/api-tokens')
        ->assertOk()
        ->assertDontSee('Token Baru Berhasil Dibuat:')
        ->assertSee('Skrip Monitoring BMKG')
        ->assertSee('Belum pernah digunakan');
});

test('enforces 10-token cap per user account', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    foreach (range(1, 10) as $index) {
        $user->createToken("Token {$index}");
    }

    $this->actingAs($user)
        ->from('/profile/api-tokens')
        ->post('/profile/api-tokens', ['name' => 'Token 11'])
        ->assertRedirect('/profile/api-tokens')
        ->assertSessionHasErrors('quota');

    expect($user->tokens()->count())->toBe(10);
});

test('owner can revoke own token while cross-user revocation leaves target token intact', function () {
    $owner = User::factory()->create(['role' => UserRole::User]);
    $otherUser = User::factory()->create(['role' => UserRole::User]);

    $ownerToken = $owner->createToken('Token Pemilik')->accessToken;

    $this->actingAs($otherUser)
        ->delete("/profile/api-tokens/{$ownerToken->id}")
        ->assertNotFound();

    expect(PersonalAccessToken::query()->whereKey($ownerToken->id)->exists())->toBeTrue();

    $this->actingAs($owner)
        ->delete("/profile/api-tokens/{$ownerToken->id}")
        ->assertRedirect('/profile/api-tokens')
        ->assertSessionHas('status');

    expect(PersonalAccessToken::query()->whereKey($ownerToken->id)->exists())->toBeFalse();
});
