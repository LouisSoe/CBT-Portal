<?php

namespace Tests\Feature;

use App\Models\PlanOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DbSanityTest extends TestCase
{
    use RefreshDatabase;

    public function test_koneksi_test_memakai_database_terpisah(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('cbt_portal_test', DB::connection()->getDatabaseName());
        $this->assertNotSame('cbt_portal', DB::connection()->getDatabaseName());
    }

    public function test_tabel_benar_benar_dibuat(): void
    {
        foreach ([
            'users',
            'plan_options',
            'subscriptions',
            'exam_urls',
            'teacher_settings',
            'activation_sessions',
            'activity_logs',
        ] as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Tabel {$table} tidak ditemukan."
            );
        }
    }

    public function test_data_benar_benar_tersimpan_ke_database(): void
    {
        PlanOption::factory()->create(['name' => 'Bukti Tersimpan']);

        $this->assertDatabaseHas('plan_options', ['name' => 'Bukti Tersimpan']);
        $this->assertSame(1, DB::table('plan_options')->where('name', 'Bukti Tersimpan')->count());
    }

    public function test_refresh_database_menghapus_data_antar_test(): void
    {
        // Test sebelumnya menulis data; RefreshDatabase harus membersihkannya.
        $this->assertSame(0, PlanOption::count());
    }
}
