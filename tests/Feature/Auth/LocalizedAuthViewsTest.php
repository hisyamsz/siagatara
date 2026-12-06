<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('login and register pages render Siagatara Indonesian layout with BMKG footer and zero mmi.jpg', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk ke Siagatara')
        ->assertSee('Alamat Email')
        ->assertSee('Kata Sandi')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertDontSee('.mmi.jpg');

    $this->get('/register')
        ->assertOk()
        ->assertSee('Daftar Akun Siagatara')
        ->assertSee('Nama Lengkap')
        ->assertSee('Konfirmasi Kata Sandi')
        ->assertSee('Sumber data resmi:')
        ->assertSee('BMKG')
        ->assertDontSee('.mmi.jpg');
});

test('failed login and invalid registration return Bahasa Indonesia messages', function () {
    $this->from('/login')
        ->post('/login', [
            'email' => 'tidak-ada@siagatara.id',
            'password' => 'salah-banget',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->followRedirects(
        $this->post('/login', [
            'email' => 'tidak-ada@siagatara.id',
            'password' => 'salah-banget',
        ])
    )->assertSee('Email atau kata sandi tidak sesuai dengan catatan kami.');

    $this->from('/register')
        ->post('/register', [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '456',
        ])
        ->assertRedirect('/register');

    $this->get('/register')
        ->assertSee('wajib diisi');
});
