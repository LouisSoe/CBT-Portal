<?php

namespace Tests\Feature;

use App\Models\PlanOption;
use Database\Seeders\PlanOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlanOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_harga_adalah_harga_tetap_per_kelas(): void
    {
        $plan = PlanOption::factory()->create([
            'name' => 'Paket 3 Jam',
            'duration_hours' => 3,
            'price' => 60000,
        ]);

        // Tidak ada kolom per-siswa: harga melekat pada paket/kelas.
        $this->assertFalse(
            Schema::hasColumn('plan_options', 'price_per_student'),
            'Harga tidak boleh dihitung per siswa.'
        );
        $this->assertSame('60000.00', $plan->price);
    }

    public function test_scope_active_hanya_mengembalikan_paket_aktif(): void
    {
        PlanOption::factory()->create(['name' => 'Aktif']);
        PlanOption::factory()->inactive()->create(['name' => 'Nonaktif']);

        $this->assertSame(1, PlanOption::active()->count());
        $this->assertSame('Aktif', PlanOption::active()->first()->name);
    }

    public function test_seeder_paket_berjalan(): void
    {
        $this->seed(PlanOptionSeeder::class);

        $this->assertGreaterThanOrEqual(4, PlanOption::count());
        $this->assertDatabaseHas('plan_options', ['name' => 'Paket 3 Jam', 'duration_hours' => 3]);
    }

    public function test_seeder_paket_idempoten(): void
    {
        $this->seed(PlanOptionSeeder::class);
        $jumlahPertama = PlanOption::count();

        $this->seed(PlanOptionSeeder::class);

        $this->assertSame($jumlahPertama, PlanOption::count());
    }
}
