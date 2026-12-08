<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    /**
     * Seed clean production reference data and initial administrator account.
     */
    public function run(): void
    {
        $this->call([
            PopularLocationSeeder::class,
        ]);

        $email = trim((string) config('siagatara.seed_admin.email', ''));
        $password = (string) config('siagatara.seed_admin.password', '');

        if ($email === '' || $password === '') {
            return;
        }

        $name = trim((string) config('siagatara.seed_admin.name', ''));

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'Administrator Siagatara',
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ]
        );
    }
}
