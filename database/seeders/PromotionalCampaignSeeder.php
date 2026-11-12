<?php

namespace Database\Seeders;

use App\Models\PromotionalCampaign;
use Illuminate\Database\Seeder;

class PromotionalCampaignSeeder extends Seeder
{
    /**
     * Seed kampanye promosi default.
     */
    public function run(): void
    {
        PromotionalCampaign::query()->updateOrCreate(
            ['code' => 'LAUNCH-2026'],
            [
                'name' => 'Promo Peluncuran CBT Edupongo',
                'type' => PromotionalCampaign::TYPE_REGISTRATION_TRIAL,
                'description' => 'Program promo uji coba gratis 1 sesi ujian untuk guru baru yang mendaftar.',
                'banner_message' => 'Daftar sekarang dan dapatkan 1 Token Ujian Gratis (Durasi 2 Jam, Maks. 40 Siswa)!',
                'duration_hours' => 2,
                'max_students' => 40,
                'max_claims' => 500, // Batas kuota 500 pendaftar pertama
                'claimed_count' => 0,
                'starts_at' => now()->startOfDay(),
                'ends_at' => now()->addMonths(2)->endOfDay(),
                'is_active' => true,
            ]
        );
    }
}
