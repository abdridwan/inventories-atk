<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        // Akun default untuk pengujian role Admin dan Pegawai (password: "password").
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@bps.go.id',
                'password' => Hash::make('password'), // sesuaikan dengan password default di UserFactory
                'role' => UserRole::Admin, // sesuaikan dengan state ->admin() di UserFactory
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['username' => 'pegawai'],
            [
                'name' => 'Pegawai Contoh',
                'email' => 'pegawai@bps.go.id',
                'password' => Hash::make('password'),
                'role' => UserRole::User,
                'email_verified_at' => now(),
            ]
        );
    }
}
