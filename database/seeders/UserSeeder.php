<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun guru default untuk pengembangan lokal.
     *
     * PENTING: ganti password sebelum dipakai di lingkungan nyata.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'guru'],
            [
                'full_name' => 'Guru Demo',
                'email' => 'guru@cbt-portal.test',
                'phone' => '081200000001',
                'password' => 'password',
                'role' => 'teacher',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name' => 'Admin Portal',
                'email' => 'admin@cbt-portal.test',
                'phone' => '081200000002',
                'password' => 'password',
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );
    }
}
