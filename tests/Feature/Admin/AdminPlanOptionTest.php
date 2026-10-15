<?php

namespace Tests\Feature\Admin;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlanOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_daftar_paket(): void
    {
        $admin = User::factory()->admin()->create();
        PlanOption::factory()->create(['name' => 'Paket Harian']);
        PlanOption::factory()->create(['name' => 'Paket Mingguan']);

        $response = $this->actingAs($admin)->get(route('admin.plans.index'));

        $response->assertOk()
            ->assertSee('Paket Harian')
            ->assertSee('Paket Mingguan');
    }

    public function test_admin_dapat_membuat_paket_baru(): void
    {
        $admin = User::factory()->admin()->create();

        $payload = [
            'name' => 'Paket Ujian Akhir',
            'duration_hours' => 48,
            'price' => 35000,
            'description' => 'Paket 2 hari penuh untuk ujian sekolah.',
            'is_active' => '1',
        ];

        $response = $this->actingAs($admin)->post(route('admin.plans.store'), $payload);

        $response->assertRedirect(route('admin.plans.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('plan_options', [
            'name' => 'Paket Ujian Akhir',
            'duration_hours' => 48,
            'price' => 35000,
            'is_active' => true,
        ]);

        $createdPlan = PlanOption::where('name', 'Paket Ujian Akhir')->first();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_create_plan',
            'subject_type' => PlanOption::class,
            'subject_id' => $createdPlan->id,
        ]);
    }

    public function test_validasi_pembuatan_paket(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [])
            ->assertSessionHasErrors(['name', 'duration_hours', 'price']);
    }

    public function test_admin_dapat_mengedit_paket(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = PlanOption::factory()->create([
            'name' => 'Paket Standar',
            'price' => 20000,
            'duration_hours' => 24,
        ]);

        $payload = [
            'name' => 'Paket Standar Baru',
            'price' => 25000,
            'duration_hours' => 24,
            'description' => 'Diperbarui',
            'is_active' => '0',
        ];

        $response = $this->actingAs($admin)->put(route('admin.plans.update', $plan), $payload);

        $response->assertRedirect(route('admin.plans.index'));
        $response->assertSessionHas('success');

        $plan->refresh();
        $this->assertSame('Paket Standar Baru', $plan->name);
        $this->assertSame('25000.00', (string) $plan->price);
        $this->assertFalse($plan->is_active);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_update_plan',
            'subject_type' => PlanOption::class,
            'subject_id' => $plan->id,
        ]);
    }

    public function test_admin_dapat_menghapus_paket_tanpa_subscription(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = PlanOption::factory()->create(['name' => 'Paket Hapus']);

        $response = $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan));

        $response->assertRedirect(route('admin.plans.index'));
        $this->assertDatabaseMissing('plan_options', ['id' => $plan->id]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_delete_plan',
        ]);
    }

    public function test_admin_tidak_bisa_menghapus_paket_yang_sudah_memiliki_subscription(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = PlanOption::factory()->create(['name' => 'Paket Terikat']);
        Subscription::factory()->create(['plan_option_id' => $plan->id]);

        $response = $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('plan_options', ['id' => $plan->id]);
    }
}
