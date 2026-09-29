<?php

namespace Database\Seeders;

use App\Models\PlanOption;
use Illuminate\Database\Seeder;

class PlanOptionSeeder extends Seeder
{
    /**
     * Paket langganan default. Harga bersifat TETAP PER KELAS.
     */
    public function run(): void
    {
        $plans = [
            ['name' => 'Paket 1 Jam', 'duration_hours' => 1, 'price' => 25000, 'description' => 'Token 1 kelas, berlaku 1 jam.'],
            ['name' => 'Paket 2 Jam', 'duration_hours' => 2, 'price' => 45000, 'description' => 'Token 1 kelas, berlaku 2 jam.'],
            ['name' => 'Paket 3 Jam', 'duration_hours' => 3, 'price' => 60000, 'description' => 'Token 1 kelas, berlaku 3 jam.'],
            ['name' => 'Paket 6 Jam', 'duration_hours' => 6, 'price' => 110000, 'description' => 'Token 1 kelas, berlaku 6 jam.'],
        ];

        foreach ($plans as $plan) {
            PlanOption::query()->updateOrCreate(
                ['name' => $plan['name']],
                $plan + ['is_active' => true],
            );
        }
    }
}
