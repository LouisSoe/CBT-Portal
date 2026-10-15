<?php

namespace Tests\Feature\Admin;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_daftar_subscription_dan_token_lintas_guru(): void
    {
        $admin = User::factory()->admin()->create();
        $guru1 = User::factory()->create(['full_name' => 'Guru Satu']);
        $guru2 = User::factory()->create(['full_name' => 'Guru Dua']);

        $planA = PlanOption::factory()->create(['name' => 'Paket Kilat']);
        $planB = PlanOption::factory()->create(['name' => 'Paket Seharian']);

        $sub1 = Subscription::factory()->create([
            'user_id' => $guru1->id,
            'plan_option_id' => $planA->id,
            'order_id' => 'CBT-ORDER-111',
            'status' => 'paid',
            'token' => 'TOKEN-111',
        ]);

        $sub2 = Subscription::factory()->create([
            'user_id' => $guru2->id,
            'plan_option_id' => $planB->id,
            'order_id' => 'CBT-ORDER-222',
            'status' => 'pending',
            'token' => null,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.subscriptions.index'));
        $response->assertOk()
            ->assertSee('CBT-ORDER-111')
            ->assertSee('CBT-ORDER-222')
            ->assertSee('Guru Satu')
            ->assertSee('Guru Dua')
            ->assertSee('Paket Kilat')
            ->assertSee('Paket Seharian');

        // Filter status
        $responseStatus = $this->actingAs($admin)->get(route('admin.subscriptions.index', ['status' => 'paid']));
        $responseStatus->assertOk()
            ->assertSee('CBT-ORDER-111')
            ->assertDontSee('CBT-ORDER-222');

        // Filter search nama guru / order id
        $responseSearch = $this->actingAs($admin)->get(route('admin.subscriptions.index', ['search' => 'Guru Satu']));
        $responseSearch->assertOk()
            ->assertSee('CBT-ORDER-111')
            ->assertDontSee('CBT-ORDER-222');
    }

    public function test_admin_dapat_membatalkan_pesanan_subscription(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create();
        $sub = Subscription::factory()->create([
            'user_id' => $guru->id,
            'order_id' => 'CBT-ORDER-BATAL',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.subscriptions.cancel', $sub));
        $response->assertRedirect();

        $this->assertSame('cancelled', $sub->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_cancel_subscription',
            'subject_type' => Subscription::class,
            'subject_id' => $sub->id,
        ]);
    }
}
