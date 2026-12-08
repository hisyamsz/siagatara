<?php

use App\Providers\AppServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

afterEach(function () {
    URL::forceScheme(null);
});

function bootAppWithUrl(string $url): void
{
    $provider = app()->getProvider(AppServiceProvider::class);
    expect($provider)->not->toBeNull();

    Config::set('app.url', $url);
    $provider->boot();
}

test('healthcheck endpoint /up returns 200', function () {
    $this->get('/up')->assertOk();
});

test('app forces https URLs when APP_URL starts with https', function () {
    bootAppWithUrl('https://siagatara.example.test');

    $proxyHeaders = [
        'Host' => 'siagatara.example.test',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'siagatara.example.test',
    ];

    expect(url('/cuaca'))->toStartWith('https://');
    $this->withHeaders($proxyHeaders)->get('/pantauan')->assertRedirect('https://siagatara.example.test/login');

    $schema = $this->withHeaders($proxyHeaders)->getJson('/docs/api.json')->assertOk()->json();
    expect($schema['servers'][0]['url'] ?? '')->toStartWith('https://');
});

test('app keeps http URLs when APP_URL starts with http', function () {
    URL::forceScheme(null);
    bootAppWithUrl('http://127.0.0.1:8080');

    expect(url('/cuaca'))->toStartWith('http://');
    $location = $this->get('/pantauan')->assertRedirect()->headers->get('Location');
    expect($location)->toStartWith('http://')->toEndWith('/login');
});

test('public and auth pages render BMKG and wilayah.id footer without .mmi.jpg hotlinks', function () {
    Http::fake();

    $routes = ['/', '/gempa', '/cuaca', '/peringatan-dini', '/laporan', '/login', '/register'];

    foreach ($routes as $route) {
        $this->get($route)
            ->assertOk()
            ->assertSee('favicon.svg')
            ->assertSee('BMKG')
            ->assertSee('wilayah.id')
            ->assertDontSee('.mmi.jpg');
    }
});

test('guest can access scramble api docs and openapi json with BMKG attribution', function () {
    $this->get('/docs/api')->assertOk();

    $schema = $this->getJson('/docs/api.json')->assertOk()->json();

    expect($schema['info']['description'] ?? '')->toContain('BMKG');
    expect(count($schema['paths'] ?? []))->toBeGreaterThanOrEqual(11);
});

test('console schedule registers siagatara:sync-bmkg every ten minutes with overlap protection', function () {
    $schedule = app(Schedule::class);
    $events = collect($schedule->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'siagatara:sync-bmkg'));

    expect($events)->toHaveCount(1);

    $event = $events->first();
    expect($event->expression)->toBe('*/10 * * * *');
    expect($event->withoutOverlapping)->toBeTrue();

    $this->artisan('schedule:list')
        ->expectsOutputToContain('siagatara:sync-bmkg')
        ->assertSuccessful();
});

test('production cache commands including config:cache and scramble:cache succeed cleanly', function () {
    try {
        expect(Artisan::call('config:cache'))->toBe(0);
        expect(Artisan::call('route:cache'))->toBe(0);
        expect(Artisan::call('view:cache'))->toBe(0);
        expect(Artisan::call('scramble:cache'))->toBe(0);
    } finally {
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        Artisan::call('scramble:clear');
    }
});
