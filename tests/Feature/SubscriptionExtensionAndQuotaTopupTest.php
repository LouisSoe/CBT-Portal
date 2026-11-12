<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubscriptionExtensionAndQuotaTopupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guru_dapat_menggunakan_perpanjangan_waktu_darurat_5_menit_gratis_maksimal_satu_kali(): void
    {
        $teacher = User::factory()->create();
        $initialExpiry = now()->addMinutes(10);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'token_expired_at' => $initialExpiry,
            'emergency_extensions_used' => 0,
        ]);

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $subscription->refresh();
        $this->assertEquals(1, $subscription->emergency_extensions_used);
        $this->assertEquals(5, $subscription->extra_duration_minutes);
        // Expiry must be 10 + 5 = 15 minutes from start
        $this->assertEquals($initialExpiry->copy()->addMinutes(5)->toDateTimeString(), $subscription->token_expired_at->toDateTimeString());
        $this->assertDatabaseHas('subscription_addons', [
            'subscription_id' => $subscription->id,
            'type' => 'emergency_extension',
            'extra_minutes' => 5,
            'amount' => 0,
            'status' => 'paid',
        ]);
    }

    public function test_perpanjangan_darurat_menolak_token_yang_sudah_memakai_jatah_gratis(): void
    {
        $teacher = User::factory()->create();
        $initialExpiry = now()->addMinutes(10);

        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $teacher->id,
            'token_expired_at' => $initialExpiry,
            'emergency_extensions_used' => 1,
        ]);

        $response = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/darurat-perpanjang");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $subscription->refresh();
        $this->assertEquals(1, $subscription->emergency_extensions_used);
        $this->assertEquals($initialExpiry->toDateTimeString(), $subscription->token_expired_at->toDateTimeString());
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

    public function test_topup_kuota_siswa_dan_durasi_tambahan_menambah_kapasitas_dan_waktu(): void
    {
        $teacher = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);

        $subscription = Subscription::factory()->paid(2)->create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'max_students' => 2,
        ]);

        // Siswa 1 & 2 masuk -> Sukses
        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa 1',
        ])->assertOk();

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa 2',
        ])->assertOk();

        // Siswa 3 masuk -> Ditolak karena kuota penuh
        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa 3',
        ])->assertStatus(422);

        // Guru membeli paket top-up kuota +10 siswa
        $addonResponse = $this->actingAs($teacher)
            ->post("/token/{$subscription->id}/addons", [
                'type' => 'extra_students',
                'option_value' => 10,
            ]);

        $addonResponse->assertRedirect();
        $addonResponse->assertSessionHas('success');

        $subscription->refresh();
        $this->assertEquals(12, $subscription->max_students);
        $this->assertEquals(10, $subscription->extra_students_added);

        // Siswa 3 mencoba masuk lagi -> Sukses!
        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa 3',
        ])->assertOk();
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
}
