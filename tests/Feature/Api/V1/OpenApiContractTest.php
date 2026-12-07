<?php

test('guest can load scramble docs and openapi json exposing all 14 v1 endpoints with bearer security metadata', function () {
    $this->get('/docs/api')->assertOk();

    $schema = $this->getJson('/docs/api.json')
        ->assertOk()
        ->json();

    expect($schema['info']['version'] ?? null)->toBe('1.0.0');
    expect($schema['info']['description'] ?? '')->toContain('BMKG');
    expect($schema['components']['securitySchemes'] ?? [])->not->toBeEmpty();

    $paths = $schema['paths'] ?? [];

    $expectedPublicOperations = [
        ['/auth/login', 'post'],
        ['/earthquakes', 'get'],
        ['/earthquakes/{id}', 'get'],
        ['/weather-alerts', 'get'],
        ['/weather/{adm4}', 'get'],
        ['/regions/{level}', 'get'],
        ['/reports', 'get'],
        ['/stats/summary', 'get'],
    ];

    foreach ($expectedPublicOperations as [$path, $method]) {
        $operation = $paths[$path][$method] ?? null;

        expect($operation)->not->toBeNull("Missing public operation {$method} {$path}");
        expect($operation['security'] ?? null)->toBe([]);
    }

    $expectedProtectedOperations = [
        ['/auth/logout', 'post'],
        ['/reports', 'post'],
        ['/watched-locations', 'get'],
        ['/watched-locations', 'post'],
        ['/watched-locations/{watchedLocation}', 'delete'],
        ['/admin/sync', 'post'],
    ];

    foreach ($expectedProtectedOperations as [$path, $method]) {
        $operation = $paths[$path][$method] ?? null;

        expect($operation)->not->toBeNull("Missing protected operation {$method} {$path}");
        $effectiveSecurity = array_key_exists('security', $operation)
            ? $operation['security']
            : ($schema['security'] ?? []);
        expect($effectiveSecurity)->not->toBeEmpty("Missing Bearer security on {$method} {$path}");
    }

    $expectedTags = [
        ['/auth/login', 'post', 'Autentikasi'],
        ['/auth/logout', 'post', 'Autentikasi'],
        ['/earthquakes', 'get', 'Gempa Bumi'],
        ['/earthquakes/{id}', 'get', 'Gempa Bumi'],
        ['/weather-alerts', 'get', 'Cuaca & Wilayah'],
        ['/weather/{adm4}', 'get', 'Cuaca & Wilayah'],
        ['/regions/{level}', 'get', 'Cuaca & Wilayah'],
        ['/reports', 'get', 'Laporan Warga'],
        ['/reports', 'post', 'Laporan Warga'],
        ['/stats/summary', 'get', 'Statistik'],
        ['/watched-locations', 'get', 'Wilayah Pantauan'],
        ['/watched-locations', 'post', 'Wilayah Pantauan'],
        ['/watched-locations/{watchedLocation}', 'delete', 'Wilayah Pantauan'],
        ['/admin/sync', 'post', 'Admin'],
    ];

    foreach ($expectedTags as [$path, $method, $expectedTag]) {
        expect($paths[$path][$method]['tags'] ?? [])->toBe([$expectedTag]);
    }

    $loginResponses = $paths['/auth/login']['post']['responses'] ?? [];
    $login200Props = $loginResponses['200']['content']['application/json']['schema']['properties'] ?? [];
    expect(array_keys($login200Props))->toContain('token', 'token_type', 'device_name', 'user');
    expect($loginResponses)->toHaveKey('429');

    $sync200Props = $paths['/admin/sync']['post']['responses']['200']['content']['application/json']['schema']['properties'] ?? [];
    expect(array_keys($sync200Props))->toContain('overall_status', 'message', 'synced_at', 'duration_ms', 'logs');
    expect($sync200Props['duration_ms']['type'] ?? null)->toBe('integer');
    expect($sync200Props['logs']['items']['$ref'] ?? null)->toBe('#/components/schemas/SyncLogResource');
    expect($schema['components']['schemas'] ?? [])->toHaveKey('SyncLogResource');
});
