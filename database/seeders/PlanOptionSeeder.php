<?php

namespace Database\Seeders;

use App\Models\PlanOption;
use Illuminate\Database\Seeder;

class PlanOptionSeeder extends Seeder
{
    /**
     * Paket langganan: Berjenjang kapasitas siswa (B2C) dan Lisensi Institusi Tahunan (B2B).
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Paket 1 Jam',
                'duration_hours' => 1,
                'max_students' => 40,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 25000,
                'description' => 'Token 1 kelas (maks. 40 siswa), berlaku 1 jam.',
            ],
            [
                'name' => 'Paket 2 Jam',
                'duration_hours' => 2,
                'max_students' => 40,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 45000,
                'description' => 'Token 1 kelas (maks. 40 siswa), berlaku 2 jam.',
            ],
            [
                'name' => 'Paket 3 Jam',
                'duration_hours' => 3,
                'max_students' => 40,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 60000,
                'description' => 'Token 1 kelas (maks. 40 siswa), berlaku 3 jam.',
            ],
            [
                'name' => 'Paket 6 Jam',
                'duration_hours' => 6,
                'max_students' => 120,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 110000,
                'description' => 'Token 1 kelas (maks. 120 siswa), berlaku 6 jam.',
            ],
            [
                'name' => 'Paket Multi-Kelas',
                'duration_hours' => 3,
                'max_students' => 120,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 65000,
                'description' => 'Cocok untuk 2-3 kelas paralel (maks. 120 siswa), aktif 3 jam.',
            ],
            [
                'name' => 'Paket Akbar / Angkatan',
                'duration_hours' => 4,
                'max_students' => 300,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 140000,
                'description' => 'Cocok untuk ujian gabungan satu angkatan (maks. 300 siswa), aktif 4 jam.',
            ],
            [
                'name' => 'Lisensi Tahunan Sekolah (Dana BOS)',
                'duration_hours' => 8760,
                'max_students' => 600,
                'billing_type' => PlanOption::BILLING_ANNUAL_SCHOOL,
                'price' => 12000000,
                'description' => 'Lisensi institusi 1 tahun ajaran (s.d. 600 siswa). Ujian sepuasnya untuk seluruh guru sekolah, laporan SPJ resmi & branding logo sekolah.',
            ],
        ];

        foreach ($plans as $plan) {
            PlanOption::query()->updateOrCreate(
                ['name' => $plan['name']],
                $plan + ['is_active' => true],
            );
        }
    }
}
