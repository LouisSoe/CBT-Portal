<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionAddon;
use App\Models\TeacherSetting;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubscriptionExtensionAndQuotaTopupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guru_tidak_bisa_menggunakan_perpanjangan_darurat_jika_token_belum_expired(): void
    {
        $teacher = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'token_expired_at' => now()->addMinutes(15),
            'emergency_extensions_used' => 0,
        ]);

        $this->assertFalse($subscription->canExtendEmergency());

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $subscription->refresh();
        $this->assertEquals(0, $subscription->emergency_extensions_used);
    }

    public function test_guru_dapat_menggunakan_perpanjangan_waktu_darurat_5_menit_gratis_ketika_30_menit_pertama_setelah_expired(): void
    {
        $teacher = User::factory()->create();
        $expiredAt = now()->subMinutes(10);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'status' => 'expired',
            'token_expired_at' => $expiredAt,
            'emergency_extensions_used' => 0,
        ]);

        $this->assertTrue($subscription->canExtendEmergency());

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $subscription->refresh();
        $this->assertEquals(1, $subscription->emergency_extensions_used);
        $this->assertEquals(5, $subscription->extra_duration_minutes);
        $this->assertEquals('paid', $subscription->status);
        $this->assertTrue($subscription->token_expired_at->isFuture());

        $this->assertDatabaseHas('subscription_addons', [
            'subscription_id' => $subscription->id,
            'type' => 'emergency_extension',
            'extra_minutes' => 5,
            'amount' => 0,
            'status' => 'paid',
        ]);
    }

    public function test_perpanjangan_darurat_ditolak_jika_sudah_melewati_30_menit_setelah_expired(): void
    {
        $teacher = User::factory()->create();
        $expiredAt = now()->subMinutes(35);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'status' => 'expired',
            'token_expired_at' => $expiredAt,
            'emergency_extensions_used' => 0,
        ]);

        $this->assertFalse($subscription->canExtendEmergency());

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $subscription->refresh();
        $this->assertEquals(0, $subscription->emergency_extensions_used);
    }

    public function test_perpanjangan_darurat_menolak_token_yang_sudah_memakai_jatah_gratis(): void
    {
        $teacher = User::factory()->create();
        $expiredAt = now()->subMinutes(10);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'status' => 'expired',
            'token_expired_at' => $expiredAt,
            'emergency_extensions_used' => 1,
        ]);

        $this->assertFalse($subscription->canExtendEmergency());

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $subscription->refresh();
        $this->assertEquals(1, $subscription->emergency_extensions_used);
    }

    public function test_perpanjangan_darurat_mengaktifkan_kembali_token_yang_baru_saja_expired(): void
    {
        $teacher = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'status' => 'expired',
            'token_expired_at' => now()->subMinutes(10),
            'emergency_extensions_used' => 0,
        ]);

        // Siswa mencoba masuk token yang expired -> Gagal
        $resBefore = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);
        $resBefore->assertStatus(422);

        // Guru melakukan perpanjangan darurat +5 menit
        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $subscription->refresh();
        $this->assertEquals('paid', $subscription->status);
        $this->assertTrue($subscription->token_expired_at->isFuture());

        // Siswa mencoba masuk kembali -> Berhasil!
        $resAfter = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);
        $resAfter->assertOk();
        $resAfter->assertJsonPath('data.exam_url', $exam->final_url);
    }

    public function test_topup_addon_melalui_midtrans_membuat_pesanan_pending_dan_tidak_mengubah_data_sebelum_lunas(): void
    {
        $teacher = User::factory()->create();
        $initialMaxStudents = 30;
        $initialExpiry = now()->addHour();

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'max_students' => $initialMaxStudents,
            'token_expired_at' => $initialExpiry,
        ]);

        // 1. Guru memilih tambah durasi 30 menit (Rp 3.000) dan kuota 10 siswa (Rp 5.000) -> total Rp 8.000
        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/addons", [
                'duration_option' => 30,
                'quota_option' => '10',
                'payment_method' => 'bca_va',
            ]);

        $addon = SubscriptionAddon::where('subscription_id', $subscription->id)->latest('id')->firstOrFail();
        $response->assertRedirect(route('subscriptions.addons.show', $addon->order_id));

        // Status pesanan pending, VA number dihasilkan
        $this->assertSame('pending', $addon->status);
        $this->assertSame('combo', $addon->type);
        $this->assertEquals(8000.00, (float) $addon->amount);
        $this->assertNotEmpty($addon->va_number);

        // PENTING: Data subscription BELUM berubah sebelum pembayaran lunas
        $subscription->refresh();
        $this->assertEquals($initialMaxStudents, $subscription->max_students);
        $this->assertEquals(0, $subscription->extra_duration_minutes);

        // 2. Akses halaman konfirmasi/detail topup
        $showResponse = $this->actingAs($teacher)
            ->get(route('subscriptions.addons.show', $addon->order_id));
        $showResponse->assertOk();
        $showResponse->assertSee($addon->va_number);
        $showResponse->assertSee('8.000');
        $showResponse->assertSee('BCA Virtual Account');

        // 3. Verifikasi pembayaran (cek status)
        $this->partialMock(MidtransService::class, function ($mock) use ($addon) {
            $mock->shouldReceive('getStatus')->with($addon->order_id)->andReturn([
                'order_id' => $addon->order_id,
                'transaction_status' => 'settlement',
            ]);
        });

        $checkResponse = $this->actingAs($teacher)
            ->post(route('subscriptions.addons.check-status', $addon->order_id));

        $checkResponse->assertRedirect(route('subscriptions.addons.show', $addon->order_id));
        $checkResponse->assertSessionHas('success');

        // 4. Setelah lunas, perubahan data token diterapkan!
        $addon->refresh();
        $subscription->refresh();

        $this->assertSame('paid', $addon->status);
        $this->assertNotNull($addon->paid_at);
        $this->assertEquals($initialMaxStudents + 10, $subscription->max_students);
        $this->assertEquals(30, $subscription->extra_duration_minutes);
    }

    public function test_topup_addon_menolak_jika_durasi_dan_kuota_tidak_dipilih(): void
    {
        $teacher = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
        ]);

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/addons", [
                'duration_option' => 0,
                'quota_option' => 'none',
                'payment_method' => 'bca_va',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_admin_dan_school_admin_dapat_override_kuota_dan_durasi_secara_langsung(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $school = School::factory()->create([
            'is_active' => true,
        ]);
        $schoolAdmin = User::factory()->create([
            'role' => 'teacher',
            'is_school_admin' => true,
            'school_id' => $school->id,
        ]);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'school_id' => $school->id,
        ]);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'max_students' => 30,
            'token_expired_at' => now()->addHour(),
        ]);

        // 1. Super Admin override: tambah waktu +30 menit & set kuota 50 siswa
        $adminResponse = $this->actingAs($admin)
            ->post("/admin/token/{$subscription->id}/override", [
                'add_minutes' => 30,
                'max_students' => 50,
            ]);

        $adminResponse->assertRedirect();
        $adminResponse->assertSessionHas('success');

        $subscription->refresh();
        $this->assertEquals(50, $subscription->max_students);

        // 2. School Admin override: set kuota menjadi Unlimited
        $schoolAdminResponse = $this->actingAs($schoolAdmin)
            ->post("/school/token/{$subscription->id}/override", [
                'is_unlimited' => 1,
            ]);

        $schoolAdminResponse->assertRedirect();
        $schoolAdminResponse->assertSessionHas('success');

        $subscription->refresh();
        $this->assertTrue($subscription->isUnlimitedStudents());
        $this->assertNull($subscription->maxStudents());
    }

    public function test_token_baru_yang_belum_dihubungkan_ke_ujian_ditolak_meskipun_guru_punya_ujian_aktif_sebelumnya(): void
    {
        $teacher = User::factory()->create();
        $oldExam = ExamUrl::factory()->create([
            'user_id' => $teacher->id,
            'exam_name' => 'Ujian Lama yang Aktif',
            'is_active' => true,
        ]);
        TeacherSetting::create([
            'user_id' => $teacher->id,
            'active_exam_url_id' => $oldExam->id,
        ]);

        // Buat subscription baru yang BELUM dihubungkan ke soal ujian (exam_url_id = null)
        $newSubscription = Subscription::factory()->paid(2)->create([
            'user_id' => $teacher->id,
            'exam_url_id' => null,
            'token_expired_at' => now()->addHours(2),
        ]);

        // Siswa mencoba masuk menggunakan token baru yang belum dihubungkan -> Harus DITOLAK
        $response = $this->postJson('/api/activation/verify', [
            'token' => $newSubscription->token,
            'student_name' => 'Siswa Baru',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'Token ini belum dihubungkan ke tautan soal ujian oleh guru Anda. Silakan hubungi guru pengawas.');

        // Guru menghubungkan token ke ujian baru
        $newExam = ExamUrl::factory()->create([
            'user_id' => $teacher->id,
            'exam_name' => 'Ujian Baru',
            'is_active' => true,
        ]);
        $newSubscription->update(['exam_url_id' => $newExam->id]);

        // Siswa mencoba masuk lagi -> Berhasil dan mendapatkan URL ujian baru!
        $responseAfter = $this->postJson('/api/activation/verify', [
            'token' => $newSubscription->token,
            'student_name' => 'Siswa Baru',
        ]);

        $responseAfter->assertOk();
        $responseAfter->assertJsonPath('data.exam_name', 'Ujian Baru');
        $responseAfter->assertJsonPath('data.redirect_url', $newExam->url);
    }
}
