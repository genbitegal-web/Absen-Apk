<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(KomisariatSeeder::class);

        // Akun Admin Korwil awal untuk inisiasi sistem nyata (segera ganti sandi setelah login pertama)
        User::firstOrCreate(
            ['email' => env('ADMIN_KORWIL_EMAIL', 'admin@genbitegal.org')],
            [
                'name' => env('ADMIN_KORWIL_NAME', 'Admin Korwil GenBI Tegal'),
                'password' => Hash::make(env('ADMIN_KORWIL_PASSWORD', 'GenbiTegal#2026')),
                'role' => UserRole::AdminKorwil,
                'komisariat_id' => null,
                'email_verified_at' => now(),
            ]
        );
    }
}
