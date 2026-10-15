<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_dialihkan_ke_login_saat_mengakses_panel_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.plans.index'))->assertRedirect(route('login'));
        $this->get(route('admin.subscriptions.index'))->assertRedirect(route('login'));
    }

    public function test_guru_biasa_ditolak_403_saat_mengakses_panel_admin(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('admin.plans.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('admin.subscriptions.index'))
            ->assertForbidden();
    }

    public function test_admin_dapat_mengakses_panel_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Panel Administrator');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Kelola Guru & Pengguna');

        $this->actingAs($admin)
            ->get(route('admin.plans.index'))
            ->assertOk()
            ->assertSee('Kelola Paket Langganan');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Semua Token & Transaksi');
    }

    public function test_sidebar_admin_hanya_menampilkan_menu_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Portal Admin')
            ->assertSee('Dashboard Admin')
            ->assertSee('Kelola Guru')
            ->assertSee('Semua Token')
            ->assertSee('Kelola Paket')
            ->assertDontSee('Daftar URL Ujian')
            ->assertDontSee('Monitoring Ujian')
            ->assertDontSee('Token Saya')
            ->assertDontSee('Beli Token');
    }
}
