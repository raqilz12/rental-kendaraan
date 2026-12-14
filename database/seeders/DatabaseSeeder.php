<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // firstOrCreate: menjalankan seeder ulang tidak me-reset
        // password akun yang sudah diganti. Di produksi isi
        // SEED_ADMIN_PASSWORD/SEED_PETUGAS_PASSWORD di .env dengan
        // password kuat sebelum seed pertama, lalu hapus dari .env.

        User::query()->firstOrCreate(
            ['email' => 'admin@rentalku.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'password')),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'petugas@rentalku.test'],
            [
                'name' => 'Petugas',
                'password' => Hash::make(env('SEED_PETUGAS_PASSWORD', 'password')),
                'role' => 'petugas',
                'email_verified_at' => now(),
            ]
        );
    }
}

