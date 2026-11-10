<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\School;
use App\Models\Subscription;
use App\Models\TeacherSetting;
use App\Models\User;
use App\Services\ExamTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentBlockingAndAppealTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $schoolAdmin;

    private ExamUrl $examUrl;

    private Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create();

        $plan = PlanOption::create([
            'name' => 'Paket 2 Jam',
            'duration_hours' => 2,
            'price' => 25000,
            'is_active' => true,
        ]);

        $this->subscription = Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $plan->id,
            'order_id' => 'PORTAL-BLOCKTEST1',
            'status' => 'paid',
            'token' => 'CLASSTOKEN12345678901234567890AB',
            'token_expired_at' => now()->addHours(2),
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $this->examUrl = ExamUrl::create([
            'user_id' => $this->teacher->id,
            'exam_name' => 'Ujian Biologi Harian',
            'url' => 'https://forms.google.com/test-biologi',
            'is_active' => true,
            'max_violations' => 2, // toleransi maksimal 2x pelanggaran
        ]);

        TeacherSetting::create([
            'user_id' => $this->teacher->id,
            'active_exam_url_id' => $this->examUrl->id,
        ]);

        $school = School::factory()->create();
        $this->schoolAdmin = User::factory()->schoolAdmin($school->id)->create();
    }

    public function test_violation_token_validation_increments_student_violation_count(): void
    {
        // 1. Siswa masuk ujian
        $verifyRes = $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Budi Santoso',
            'device_id' => 'DEVICE-ANDROID-111',
        ]);
        $verifyRes->assertOk();

        $session = ActivationSession::where('student_name', 'Budi Santoso')->first();
        $this->assertNotNull($session);
        $this->assertSame(0, $session->violation_count);
        $this->assertFalse($session->isBlocked());

        // 2. Guru generate token pelanggaran
        /** @var ExamTokenService $tokenService */
        $tokenService = app(ExamTokenService::class);
        $violationToken = $tokenService->generateViolationToken($this->teacher, $this->examUrl->id);

        // 3. Siswa melanggar ke-1x dan validasi token pelanggaran
        $valRes1 = $this->postJson('/api/tokens/validate', [
            'token' => $violationToken->token,
            'type' => 'violation',
            'student_name' => 'Budi Santoso',
            'device_id' => 'DEVICE-ANDROID-111',
            'exam_url_id' => $this->examUrl->id,
        ]);
        $valRes1->assertOk()
            ->assertJsonPath('success', true);

        $session->refresh();
        $this->assertSame(1, $session->violation_count);
        $this->assertFalse($session->isBlocked());
    }

    public function test_student_can_continue_with_violation_token_but_is_blocked_when_re_entering_exam(): void
    {
        // Siswa masuk ujian
        $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Citra Lestari',
            'device_id' => 'DEVICE-ANDROID-222',
        ])->assertOk();

        $session = ActivationSession::where('student_name', 'Citra Lestari')->first();

        /** @var ExamTokenService $tokenService */
        $tokenService = app(ExamTokenService::class);
        $violationToken = $tokenService->generateViolationToken($this->teacher, $this->examUrl->id);

        // Pelanggaran 1 (max_violations = 2) -> Lolos
        $this->postJson('/api/tokens/validate', [
            'token' => $violationToken->token,
            'type' => 'violation',
            'student_name' => 'Citra Lestari',
            'device_id' => 'DEVICE-ANDROID-222',
            'exam_url_id' => $this->examUrl->id,
        ])->assertOk();

        // Pelanggaran 2 (mencapai batas toleransi 2) -> Token pelanggaran TETAP lolos membuka kuncian layar
        $res2 = $this->postJson('/api/tokens/validate', [
            'token' => $violationToken->token,
            'type' => 'violation',
            'student_name' => 'Citra Lestari',
            'device_id' => 'DEVICE-ANDROID-222',
            'exam_url_id' => $this->examUrl->id,
        ]);
        $res2->assertOk()
            ->assertJsonPath('success', true);

        $session->refresh();
        $this->assertSame(2, $session->violation_count);
        $this->assertTrue($session->isBlocked());
        $this->assertSame('diblokir', $session->status);
        $this->assertNotNull($session->blocked_at);

        // Ketika siswa ingin MASUK UJIAN LAGI (misal buka CBT lagi / login ulang), barulah DIBLOKIR!
        $reEnterRes = $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Citra Lestari',
            'device_id' => 'DEVICE-ANDROID-222',
        ]);

        $reEnterRes->assertStatus(422);
        $this->assertStringContainsString('telah diblokir permanen', $reEnterRes->json('errors.token.0'));
    }

    public function test_blocked_student_cannot_re_enter_via_token_verification(): void
    {
        // Siapkan sesi yang sudah diblokir
        ActivationSession::factory()->create([
            'subscription_id' => $this->subscription->id,
            'exam_url_id' => $this->examUrl->id,
            'student_name' => 'Doni Firmansyah',
            'device_id' => 'DEVICE-ANDROID-333',
            'token_used' => $this->subscription->token,
            'status' => 'diblokir',
            'violation_count' => 3,
            'is_blocked' => true,
            'blocked_at' => now(),
            'activated_at' => now(),
        ]);

        // Coba login ulang dengan nama yang sama
        $reEnterNameRes = $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Doni Firmansyah',
        ]);
        $reEnterNameRes->assertStatus(422);
        $this->assertStringContainsString('telah diblokir permanen', $reEnterNameRes->json('errors.token.0'));

        // Coba login ulang dengan device_id yang sama meskipun ganti nama samaran
        $reEnterDeviceRes = $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Siswa Samaran',
            'device_id' => 'DEVICE-ANDROID-333',
        ]);
        $reEnterDeviceRes->assertStatus(422);
        $this->assertStringContainsString('telah diblokir permanen', $reEnterDeviceRes->json('errors.token.0'));
    }

    public function test_guru_can_unblock_student_from_monitoring_button(): void
    {
        $session = ActivationSession::factory()->create([
            'subscription_id' => $this->subscription->id,
            'exam_url_id' => $this->examUrl->id,
            'student_name' => 'Eka Prasetya',
            'device_id' => 'DEVICE-ANDROID-444',
            'token_used' => $this->subscription->token,
            'status' => 'diblokir',
            'violation_count' => 3,
            'is_blocked' => true,
            'blocked_at' => now(),
            'block_reason' => 'Pelanggaran ke-3 melebihi batas maksimal (2 kali)',
            'activated_at' => now(),
        ]);

        // Guru menekan tombol unblock pada monitoring
        $unblockRes = $this->actingAs($this->teacher)->post(route('monitoring.unblock', $session));

        $unblockRes->assertRedirect(route('monitoring.index'));
        $unblockRes->assertSessionHas('success');

        $session->refresh();
        $this->assertFalse($session->isBlocked());
        $this->assertSame('masuk', $session->status);
        $this->assertNotNull($session->unblocked_at);
        // Diberikan kesempatan toleransi lagi
        $this->assertSame(1, $session->violation_count);

        // Sekarang siswa dapat masuk kembali
        $reEnterRes = $this->postJson('/api/activation/verify', [
            'token' => $this->subscription->token,
            'student_name' => 'Eka Prasetya',
            'device_id' => 'DEVICE-ANDROID-444',
        ]);
        $reEnterRes->assertOk();
    }

    public function test_monitoring_page_displays_violation_and_exit_tokens_and_blocked_badge(): void
    {
        $session = ActivationSession::factory()->create([
            'subscription_id' => $this->subscription->id,
            'exam_url_id' => $this->examUrl->id,
            'student_name' => 'Fani Wijaya',
            'token_used' => $this->subscription->token,
            'status' => 'diblokir',
            'violation_count' => 3,
            'is_blocked' => true,
            'blocked_at' => now(),
            'block_reason' => 'Melebihi batas maksimal pelanggaran',
            'activated_at' => now(),
        ]);

        $response = $this->actingAs($this->teacher)->get(route('monitoring.index'));
        $response->assertOk();
        // Memastikan UI Violation Token dan Exit Token ada di Monitoring
        $response->assertSee('TOKEN PELANGGARAN', false);
        $response->assertSee('TOKEN KELUAR', false);
        $response->assertSee('Violation Token', false);
        $response->assertSee('Exit Token', false);
        // Memastikan badge DIBLOKIR dan tombol Unblock tampil
        $response->assertSee('DIBLOKIR', false);
        $response->assertSee('Unblock', false);
        $response->assertSee('Fani Wijaya', false);
    }

    public function test_school_admin_can_unblock_student_from_monitoring_button(): void
    {
        $session = ActivationSession::factory()->create([
            'subscription_id' => $this->subscription->id,
            'exam_url_id' => $this->examUrl->id,
            'student_name' => 'Gina Safitri',
            'device_id' => 'DEVICE-ANDROID-555',
            'token_used' => $this->subscription->token,
            'status' => 'diblokir',
            'violation_count' => 3,
            'is_blocked' => true,
            'blocked_at' => now(),
            'block_reason' => 'Pelanggaran ke-3 melebihi batas maksimal (2 kali)',
            'activated_at' => now(),
        ]);

        // Hubungkan ujian dengan sekolah admin
        $this->examUrl->update(['school_id' => $this->schoolAdmin->school_id]);

        $unblockRes = $this->actingAs($this->schoolAdmin)->post(route('school.monitoring.unblock', $session));

        $unblockRes->assertRedirect();
        $unblockRes->assertSessionHas('success');

        $session->refresh();
        $this->assertFalse($session->isBlocked());
        $this->assertSame('masuk', $session->status);
        $this->assertNotNull($session->unblocked_at);
        $this->assertSame(1, $session->violation_count);
    }
}
