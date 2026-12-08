<?php

use App\Enums\UserRole;
use App\Models\CitizenReport;
use App\Models\PopularLocation;
use App\Models\User;
use App\Models\WatchedLocation;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('production seeder seeds 19 popular locations and one admin without demo data', function () {
    Config::set('siagatara.seed_admin.name', 'Operator Siagatara');
    Config::set('siagatara.seed_admin.email', 'ops@siagatara.id');
    Config::set('siagatara.seed_admin.password', 'RahasiaKuat123!');

    $this->artisan('db:seed', [
        '--class' => ProductionSeeder::class,
        '--force' => true,
    ])->assertSuccessful();

    expect(PopularLocation::query()->count())->toBe(19);
    expect(User::query()->count())->toBe(1);
    expect(User::query()->where('email', 'warga@siagatara.id')->exists())->toBeFalse();
    expect(WatchedLocation::query()->count())->toBe(0);
    expect(CitizenReport::query()->count())->toBe(0);

    $admin = User::query()->where('email', 'ops@siagatara.id')->first();

    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Operator Siagatara');
    expect($admin->role)->toBe(UserRole::Admin);
    expect($admin->email_verified_at)->not->toBeNull();
    expect(Hash::check('RahasiaKuat123!', $admin->password))->toBeTrue();
});

test('production seeder is idempotent and never overwrites existing admin password name or role', function () {
    Config::set('siagatara.seed_admin.name', 'Operator Awal');
    Config::set('siagatara.seed_admin.email', 'ops@siagatara.id');
    Config::set('siagatara.seed_admin.password', 'PasswordAwal123!');

    $this->artisan('db:seed', [
        '--class' => ProductionSeeder::class,
        '--force' => true,
    ])->assertSuccessful();

    $admin = User::query()->where('email', 'ops@siagatara.id')->firstOrFail();
    $admin->forceFill([
        'name' => 'Operator Diubah',
        'password' => Hash::make('PasswordBaru999!'),
    ])->save();

    Config::set('siagatara.seed_admin.name', 'Operator Timpa');
    Config::set('siagatara.seed_admin.password', 'PasswordTimpa000!');

    $this->artisan('db:seed', [
        '--class' => ProductionSeeder::class,
        '--force' => true,
    ])->assertSuccessful();

    $admin->refresh();

    expect(PopularLocation::query()->count())->toBe(19);
    expect(User::query()->count())->toBe(1);
    expect($admin->name)->toBe('Operator Diubah');
    expect($admin->role)->toBe(UserRole::Admin);
    expect(Hash::check('PasswordBaru999!', $admin->password))->toBeTrue();
});

test('production seeder skips admin creation cleanly when seed admin credentials are missing', function () {
    Config::set('siagatara.seed_admin.email', '');
    Config::set('siagatara.seed_admin.password', '');

    $this->artisan('db:seed', [
        '--class' => ProductionSeeder::class,
        '--force' => true,
    ])->assertSuccessful();

    expect(PopularLocation::query()->count())->toBe(19);
    expect(User::query()->count())->toBe(0);
});
