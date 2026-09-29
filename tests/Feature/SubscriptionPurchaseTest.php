<?php

namespace Tests\Feature;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPurchaseTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::factory()->create();
    }

    /**
     * Tiru respons Midtrans saat pembuatan charge.
     */
    private function fakeCharge(array $vaNumbers = [['bank' => 'bca', 'va_number' => '12345678901']]): void
    {
        $this->mock(MidtransService::class, function ($mock) use ($vaNumbers) {
            $mock->shouldReceive('createCharge')->once()->andReturn(['va_numbers' => $vaNumbers]);
        });
    }

    /**
     * Tiru notifikasi webhook Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    private function fakeNotification(array $payload): void
    {
        $this->mock(MidtransService::class, function ($mock) use ($payload) {
            $mock->shouldReceive('readNotification')->andReturn($payload);
        });
    }

    // --- Halaman paket ------------------------------------------------------

    public function test_halaman_paket_dilindungi_autentikasi(): void
    {
        $this->get(route('plans.index'))->assertRedirect(route('login'));
    }

    public function test_halaman_paket_menampilkan_paket_aktif(): void
    {
        PlanOption::factory()->create(['name' => 'Paket 3 Jam', 'price' => 60000]);
        PlanOption::factory()->inactive()->create(['name' => 'Paket Nonaktif']);

        $this->actingAs($this->guru())
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Paket 3 Jam')
            ->assertSee('60.000')
            ->assertDontSee('Paket Nonaktif');
    }

    public function test_halaman_paket_menjelaskan_harga_per_kelas(): void
    {
        PlanOption::factory()->create();

        $this->actingAs($this->guru())
            ->get(route('plans.index'))
            ->assertSee('Harga tetap per kelas')
            ->assertSee('satu kelas');
    }

    // --- Checkout -----------------------------------------------------------

    public function test_halaman_checkout_menampilkan_metode_pembayaran(): void
    {
        $plan = PlanOption::factory()->create();

        $this->actingAs($this->guru())
            ->get(route('subscriptions.checkout', $plan))
            ->assertOk()
            ->assertSee('BCA Virtual Account')
            ->assertSee('BRI Virtual Account')
            ->assertSee('Mandiri E-Channel');
    }

    public function test_checkout_paket_nonaktif_ditolak(): void
    {
        $plan = PlanOption::factory()->inactive()->create();

        $this->actingAs($this->guru())
            ->get(route('subscriptions.checkout', $plan))
            ->assertRedirect(route('plans.index'));
    }

    // --- Pembuatan pesanan --------------------------------------------------

    public function test_guru_dapat_membuat_pesanan_dan_mendapat_nomor_va(): void
    {
        $this->fakeCharge();
        $guru = $this->guru();
        $plan = PlanOption::factory()->create(['price' => 60000]);

        $this->actingAs($guru)
            ->post(route('subscriptions.store', $plan), ['payment_method' => 'bca_va'])
            ->assertRedirect();

        $subscription = Subscription::firstOrFail();

        $this->assertSame($guru->id, $subscription->user_id);
        $this->assertSame('pending', $subscription->status);
        $this->assertSame('12345678901', $subscription->va_number);
        $this->assertSame('60000.00', $subscription->amount);
        $this->assertStringStartsWith('PORTAL-', $subscription->order_id);
        $this->assertNull($subscription->token);
    }

    public function test_metode_pembayaran_harus_valid(): void
    {
        $plan = PlanOption::factory()->create();

        $this->actingAs($this->guru())
            ->post(route('subscriptions.store', $plan), ['payment_method' => 'bitcoin'])
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_metode_pembayaran_wajib_dipilih(): void
    {
        $plan = PlanOption::factory()->create();

        $this->actingAs($this->guru())
            ->post(route('subscriptions.store', $plan), [])
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('subscriptions', 0);
    }

    // --- Webhook: token dihasilkan ------------------------------------------

    public function test_webhook_settlement_menandai_lunas_dan_membuat_token(): void
    {
        $plan = PlanOption::factory()->create(['duration_hours' => 3]);
        Subscription::factory()->create(['plan_option_id' => $plan->id, 'order_id' => 'PORTAL-WEBHOOK1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-WEBHOOK1',
            'transaction_status' => 'settlement',
            'fraud_status' => null,
            'va_number' => null,
        ]);

        $this->postJson(route('midtrans.webhook'))->assertOk();

        $subscription = Subscription::where('order_id', 'PORTAL-WEBHOOK1')->firstOrFail();

        $this->assertSame('paid', $subscription->status);
        $this->assertNotNull($subscription->token);
        $this->assertSame(32, strlen($subscription->token));
        $this->assertNotNull($subscription->paid_at);
        $this->assertNotNull($subscription->token_expired_at);
    }

    public function test_token_berlaku_sesuai_durasi_paket(): void
    {
        $plan = PlanOption::factory()->create(['duration_hours' => 6]);
        Subscription::factory()->create(['plan_option_id' => $plan->id, 'order_id' => 'PORTAL-DURASI1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-DURASI1',
            'transaction_status' => 'settlement',
        ]);

        $this->postJson(route('midtrans.webhook'));

        $subscription = Subscription::where('order_id', 'PORTAL-DURASI1')->firstOrFail();

        $selisih = now()->diffInMinutes($subscription->token_expired_at, false);
        $this->assertGreaterThan(355, $selisih);
        $this->assertLessThanOrEqual(360, $selisih);
    }

    public function test_webhook_capture_dengan_fraud_accept_menandai_lunas(): void
    {
        Subscription::factory()->create(['order_id' => 'PORTAL-CAPTURE1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-CAPTURE1',
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
        ]);

        $this->postJson(route('midtrans.webhook'))->assertOk();

        $this->assertSame('paid', Subscription::where('order_id', 'PORTAL-CAPTURE1')->first()->status);
    }

    public function test_webhook_capture_dengan_fraud_challenge_tetap_pending(): void
    {
        Subscription::factory()->create(['order_id' => 'PORTAL-CHALLENGE1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-CHALLENGE1',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]);

        $this->postJson(route('midtrans.webhook'))->assertOk();

        $this->assertSame('pending', Subscription::where('order_id', 'PORTAL-CHALLENGE1')->first()->status);
    }

    public function test_webhook_deny_menandai_gagal(): void
    {
        Subscription::factory()->create(['order_id' => 'PORTAL-DENY1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-DENY1',
            'transaction_status' => 'deny',
        ]);

        $this->postJson(route('midtrans.webhook'));

        $this->assertSame('failed', Subscription::where('order_id', 'PORTAL-DENY1')->first()->status);
    }

    public function test_webhook_expire_menandai_gagal(): void
    {
        Subscription::factory()->create(['order_id' => 'PORTAL-EXPIRE1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-EXPIRE1',
            'transaction_status' => 'expire',
        ]);

        $this->postJson(route('midtrans.webhook'));

        $this->assertSame('failed', Subscription::where('order_id', 'PORTAL-EXPIRE1')->first()->status);
    }

    // --- Idempotensi --------------------------------------------------------

    public function test_webhook_berulang_tidak_membuat_token_baru(): void
    {
        $plan = PlanOption::factory()->create();
        Subscription::factory()->create(['plan_option_id' => $plan->id, 'order_id' => 'PORTAL-DOUBLE1']);

        $this->fakeNotification([
            'order_id' => 'PORTAL-DOUBLE1',
            'transaction_status' => 'settlement',
        ]);

        $this->postJson(route('midtrans.webhook'));
        $tokenPertama = Subscription::where('order_id', 'PORTAL-DOUBLE1')->first()->token;

        $this->postJson(route('midtrans.webhook'));
        $this->postJson(route('midtrans.webhook'));

        $this->assertSame($tokenPertama, Subscription::where('order_id', 'PORTAL-DOUBLE1')->first()->token);
    }

    public function test_webhook_order_tidak_dikenal_tetap_membalas_ok(): void
    {
        // Midtrans harus selalu menerima 200 agar tidak mengulang tanpa henti.
        $this->fakeNotification([
            'order_id' => 'PORTAL-TIDAK-ADA',
            'transaction_status' => 'settlement',
        ]);

        $this->postJson(route('midtrans.webhook'))->assertOk();
    }

    // --- Cek status ---------------------------------------------------------

    public function test_guru_dapat_mengecek_status_pembayaran(): void
    {
        $guru = $this->guru();
        $plan = PlanOption::factory()->create();
        $subscription = Subscription::factory()->create([
            'user_id' => $guru->id,
            'plan_option_id' => $plan->id,
            'order_id' => 'PORTAL-CEK1',
        ]);

        // partialMock: getStatus ditiru, parseNotification tetap asli.
        $this->partialMock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('getStatus')->once()->andReturn([
                'order_id' => 'PORTAL-CEK1',
                'transaction_status' => 'settlement',
            ]);
        });

        $this->actingAs($guru)
            ->post(route('subscriptions.check-status', 'PORTAL-CEK1'))
            ->assertRedirect(route('subscriptions.show', 'PORTAL-CEK1'))
            ->assertSessionHas('success');

        $this->assertSame('paid', $subscription->refresh()->status);
    }

    public function test_cek_status_belum_dibayar_memberi_info(): void
    {
        $guru = $this->guru();
        Subscription::factory()->create(['user_id' => $guru->id, 'order_id' => 'PORTAL-CEK2']);

        $this->partialMock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('getStatus')->andReturn([
                'order_id' => 'PORTAL-CEK2',
                'transaction_status' => 'pending',
            ]);
        });

        $this->actingAs($guru)
            ->post(route('subscriptions.check-status', 'PORTAL-CEK2'))
            ->assertSessionHas('info');
    }

    public function test_pesanan_lunas_tidak_memanggil_midtrans_lagi(): void
    {
        $guru = $this->guru();
        Subscription::factory()->paid()->create(['user_id' => $guru->id, 'order_id' => 'PORTAL-LUNAS1']);

        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldNotReceive('getStatus');
        });

        $this->actingAs($guru)
            ->post(route('subscriptions.check-status', 'PORTAL-LUNAS1'))
            ->assertSessionHas('success');
    }

    // --- Keamanan akses -----------------------------------------------------

    public function test_guru_tidak_dapat_melihat_pesanan_guru_lain(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();
        Subscription::factory()->create(['user_id' => $lain->id, 'order_id' => 'PORTAL-ORANGLAIN']);

        $this->actingAs($guru)
            ->get(route('subscriptions.show', 'PORTAL-ORANGLAIN'))
            ->assertForbidden();
    }

    public function test_guru_tidak_dapat_mengecek_pesanan_guru_lain(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();
        Subscription::factory()->create(['user_id' => $lain->id, 'order_id' => 'PORTAL-ORANGLAIN2']);

        $this->actingAs($guru)
            ->post(route('subscriptions.check-status', 'PORTAL-ORANGLAIN2'))
            ->assertForbidden();
    }

    public function test_halaman_token_hanya_menampilkan_milik_guru(): void
    {
        $guru = $this->guru();
        $lain = User::factory()->create();

        Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'order_id' => 'PORTAL-MILIKKU',
            'token' => 'TOKENMILIKKU1234567890ABCDEFGHIJ',
        ]);
        Subscription::factory()->paid()->create([
            'user_id' => $lain->id,
            'order_id' => 'PORTAL-MILIKORANG',
            'token' => 'TOKENORANGLAIN1234567890ABCDEFG',
        ]);

        $this->actingAs($guru)
            ->get(route('subscriptions.index'))
            ->assertOk()
            ->assertSee('PORTAL-MILIKKU')
            ->assertDontSee('PORTAL-MILIKORANG');
    }

    // --- Layanan langsung ---------------------------------------------------

    public function test_token_dapat_dipakai_sampai_kedaluwarsa(): void
    {
        $plan = PlanOption::factory()->create(['duration_hours' => 2]);
        $subscription = Subscription::factory()->create([
            'plan_option_id' => $plan->id,
            'order_id' => 'PORTAL-EXP1',
        ]);

        app(SubscriptionService::class)->handlePaymentNotification([
            'order_id' => 'PORTAL-EXP1',
            'transaction_status' => 'settlement',
        ]);

        $this->assertTrue($subscription->refresh()->isTokenUsable());

        $this->travel(3)->hours();

        $this->assertFalse($subscription->refresh()->isTokenUsable());
    }

    public function test_layanan_mengabaikan_notifikasi_tanpa_order_id(): void
    {
        app(SubscriptionService::class)->handlePaymentNotification(['transaction_status' => 'settlement']);

        $this->assertDatabaseCount('subscriptions', 0);
    }
}
