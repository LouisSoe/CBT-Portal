<?php

namespace Tests\Feature;

use App\Models\PromotionalCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_campaign_management(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $this->actingAs($teacher)
            ->get(route('admin.campaigns.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_campaign_list_and_create_campaign(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.campaigns.index'))
            ->assertOk()
            ->assertSee('Kampanye Promosi');

        $payload = [
            'name' => 'Promo Hari Guru 2026',
            'code' => 'HARI-GURU',
            'type' => 'registration_trial',
            'banner_message' => 'Spesial Hari Guru: Dapatkan 1 Token Ujian Gratis!',
            'duration_hours' => 3,
            'max_students' => 50,
            'max_claims' => 200,
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addMonth()->format('Y-m-d\TH:i'),
            'is_active' => '1',
        ];

        $response = $this->actingAs($admin)
            ->post(route('admin.campaigns.store'), $payload);

        $response->assertRedirect(route('admin.campaigns.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('promotional_campaigns', [
            'name' => 'Promo Hari Guru 2026',
            'code' => 'HARI-GURU',
            'duration_hours' => 3,
            'max_students' => 50,
            'max_claims' => 200,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action_type' => 'admin_create_campaign',
        ]);
    }

    public function test_admin_can_toggle_campaign_active_status(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $campaign = PromotionalCampaign::create([
            'name' => 'Promo Ujian',
            'code' => 'PROMO-UJIAN',
            'type' => 'registration_trial',
            'duration_hours' => 2,
            'max_students' => 40,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.campaigns.toggle', $campaign))
            ->assertRedirect();

        $this->assertFalse($campaign->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.campaigns.toggle', $campaign))
            ->assertRedirect();

        $this->assertTrue($campaign->fresh()->is_active);
    }

    public function test_registration_claims_active_campaign_and_increments_count(): void
    {
        $campaign = PromotionalCampaign::create([
            'name' => 'Promo Khusus',
            'code' => 'KHUSUS-2026',
            'type' => 'registration_trial',
            'duration_hours' => 3,
            'max_students' => 45,
            'max_claims' => 10,
            'claimed_count' => 0,
            'is_active' => true,
        ]);

        $payload = [
            'username' => 'guru.campaign',
            'full_name' => 'Guru Promo, S.Pd.',
            'email' => 'guru.promo@sekolah.sch.id',
            'phone' => '081234567888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $user = User::where('username', 'guru.campaign')->firstOrFail();
        $subscription = $user->subscriptions()->first();

        $this->assertNotNull($subscription);
        $this->assertTrue($subscription->isPaid());
        $this->assertEquals(45, $subscription->maxStudents());
        $this->assertEquals(1, $campaign->fresh()->claimed_count);
    }

    public function test_registration_does_not_grant_token_when_campaign_is_inactive_or_expired(): void
    {
        // Kampanye nonaktif
        PromotionalCampaign::create([
            'name' => 'Promo Mati',
            'code' => 'MATI-2026',
            'type' => 'registration_trial',
            'is_active' => false,
        ]);

        // Kampanye kedaluwarsa
        PromotionalCampaign::create([
            'name' => 'Promo Kadaluarsa',
            'code' => 'EXPIRED-2026',
            'type' => 'registration_trial',
            'ends_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $payload = [
            'username' => 'guru.biasa',
            'full_name' => 'Guru Biasa, S.Pd.',
            'email' => 'guru.biasa@sekolah.sch.id',
            'phone' => '081234567877',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertRedirect(route('dashboard'));

        $user = User::where('username', 'guru.biasa')->firstOrFail();

        // Tidak mendapatkan token gratis karena tidak ada promo yang live
        $this->assertCount(0, $user->subscriptions);
    }

    public function test_registration_does_not_grant_token_when_campaign_quota_is_full(): void
    {
        PromotionalCampaign::create([
            'name' => 'Promo Kuota Penuh',
            'code' => 'PENUH-2026',
            'type' => 'registration_trial',
            'max_claims' => 2,
            'claimed_count' => 2, // Sudah penuh
            'is_active' => true,
        ]);

        $payload = [
            'username' => 'guru.telat',
            'full_name' => 'Guru Telat, S.Pd.',
            'email' => 'guru.telat@sekolah.sch.id',
            'phone' => '081234567866',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->post(route('register.attempt'), $payload)
            ->assertRedirect(route('dashboard'));

        $user = User::where('username', 'guru.telat')->firstOrFail();
        $this->assertCount(0, $user->subscriptions);
    }

    public function test_active_campaign_displays_banner_on_register_page(): void
    {
        $campaign = PromotionalCampaign::create([
            'name' => 'Flash Sale Pendaftaran Guru',
            'code' => 'FLASHSALE',
            'type' => 'registration_trial',
            'banner_message' => 'Daftar sekarang untuk kuota terbatas 50 siswa gratis!',
            'duration_hours' => 2,
            'max_students' => 50,
            'is_active' => true,
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Flash Sale Pendaftaran Guru')
            ->assertSee('Daftar sekarang untuk kuota terbatas 50 siswa gratis!');
    }
}
