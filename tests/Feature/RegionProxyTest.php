<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('region proxy caches wilayah.id responses for 24 hours, trims names, and serves stale fallback on outage', function () {
    Cache::flush();

    Http::fakeSequence('https://wilayah.id/api/regencies/31.json')
        ->push([
            'data' => [
                ['code' => '31.72', 'name' => 'Kota Administrasi Jakarta Utara '],
            ],
        ], 200)
        ->push('Upstream Error', 500);

    $this->getJson('/api/v1/regions/regencies?parent=31')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Kota Administrasi Jakarta Utara');

    $this->getJson('/api/v1/regions/regencies?parent=31')
        ->assertOk()
        ->assertJsonPath('data.0.code', '31.72');

    Http::assertSentCount(1);

    Cache::forget('regions:fresh:regencies:31');

    $this->getJson('/api/v1/regions/regencies?parent=31')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Kota Administrasi Jakarta Utara')
        ->assertJsonPath('meta.is_stale', true);
});

test('region proxy validates level and parent format with Indonesian messages', function () {
    $this->getJson('/api/v1/regions/planets')
        ->assertUnprocessable()
        ->assertJsonPath('errors.level.0', 'Level wilayah tidak valid. Gunakan: provinces, regencies, districts, atau villages.');

    $this->getJson('/api/v1/regions/regencies?parent=invalid')
        ->assertUnprocessable()
        ->assertJsonPath('errors.parent.0', 'Format parameter parent tidak valid untuk level regencies.');
});

test('region proxy maps upstream 404 to 404 and uncached outage to 503', function () {
    Cache::flush();

    Http::fake([
        'https://wilayah.id/api/regencies/99.json' => Http::response('Not found', 404),
        'https://wilayah.id/api/provinces.json' => Http::response('Down', 500),
    ]);

    $this->getJson('/api/v1/regions/regencies?parent=99')->assertNotFound();
    $this->getJson('/api/v1/regions/provinces')->assertStatus(503);
});
