<?php

namespace Tests\Feature;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SubscriptionModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_satu_pembelian_menghasilkan_satu_token_kelas(): void
    {
        $subscription = Subscription::factory()->paid(3)->create();

        $this->assertTrue($subscription->isPaid());
        $this->assertTrue($subscription->isTokenUsable());
        $this->assertSame(32, strlen($subscription->token));
    }

    public function test_token_tidak_terikat_perangkat(): void
    {
        // Skema tidak boleh punya kolom device_id: token dipakai bersama 1 kelas.
        $this->assertFalse(
            Schema::hasColumn('subscriptions', 'device_id'),
            'Tabel subscriptions tidak boleh memiliki kolom device_id.'
        );
    }

    public function test_token_kedaluwarsa_tidak_bisa_dipakai(): void
    {
        $subscription = Subscription::factory()->expired()->create();

        $this->assertFalse($subscription->isTokenUsable());
    }

    public function test_subscription_belum_dibayar_tidak_memiliki_token(): void
    {
        $subscription = Subscription::factory()->create();

        $this->assertFalse($subscription->isPaid());
        $this->assertFalse($subscription->isTokenUsable());
        $this->assertNull($subscription->token);
    }

    public function test_relasi_subscription_ke_user_dan_plan(): void
    {
        $user = User::factory()->create();
        $plan = PlanOption::factory()->create();

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $user->id,
            'plan_option_id' => $plan->id,
        ]);

        $this->assertTrue($subscription->user->is($user));
        $this->assertTrue($subscription->planOption->is($plan));
        $this->assertCount(1, $user->subscriptions);
        $this->assertCount(1, $plan->subscriptions);
    }

    public function test_subscription_terhapus_saat_guru_dihapus(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $user->id]);

        $user->delete();

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
    }
}
