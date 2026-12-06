<?php

use App\Models\PopularLocation;
use App\Models\User;
use Database\Seeders\PopularLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('weather explorer renders all 15 seeded popular location chips, BMKG footer, and zero mmi.jpg', function () {
    $this->seed(PopularLocationSeeder::class);

    $response = $this->get('/cuaca');

    $response->assertOk()
        ->assertSee('Prakiraan Cuaca Desa 3 Harian')
        ->assertSee('Tren Suhu 3 Hari (Per 3 Jam)')
        ->assertSee('Sumber data resmi:')
        ->assertDontSee('.mmi.jpg');

    foreach (PopularLocation::query()->orderBy('sort_order')->get() as $location) {
        $response->assertSee($location->label);
    }
});

test('weather explorer handles ?adm4= initial selection and targets watched locations for authenticated users vs login for guests', function () {
    $this->seed(PopularLocationSeeder::class);

    $this->get('/cuaca?adm4=32.73.01.1001')
        ->assertOk()
        ->assertSee('32.73.01.1001')
        ->assertSee('+ Simpan ke Wilayah Pantauan')
        ->assertSee(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/cuaca?adm4=32.73.01.1001')
        ->assertOk()
        ->assertSee(route('watched-locations.index', ['adm4' => '32.73.01.1001']));
});
