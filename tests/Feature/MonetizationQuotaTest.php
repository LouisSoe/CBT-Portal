<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonetizationQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_options_support_max_students_and_billing_types(): void
    {
        $reguler = PlanOption::create([
            'name' => 'Paket Kelas Reguler',
            'duration_hours' => 2,
            'max_students' => 40,
            'billing_type' => PlanOption::BILLING_ONE_TIME,
            'price' => 25000,
            'is_active' => true,
        ]);

        $annual = PlanOption::create([
            'name' => 'Lisensi Tahunan Sekolah',
            'duration_hours' => 8760,
            'max_students' => 600,
            'billing_type' => PlanOption::BILLING_ANNUAL_SCHOOL,
            'price' => 12000000,
            'is_active' => true,
        ]);

        $this->assertEquals(40, $reguler->max_students);
        $this->assertTrue($reguler->isOneTime());
        $this->assertEquals('Maks. 40 Siswa', $reguler->quotaLabel());

        $this->assertTrue($annual->isAnnualSchool());
        $this->assertEquals('Maks. 600 Siswa', $annual->quotaLabel());
    }

    public function test_subscription_captures_max_students_from_plan(): void
    {
        $teacher = User::factory()->create();
        $plan = PlanOption::factory()->create([
            'max_students' => 40,
            'duration_hours' => 2,
            'price' => 25000,
        ]);

        $service = app(SubscriptionService::class);
        $subscription = $service->createSubscription($teacher, [
            'plan_option_id' => $plan->id,
            'payment_method' => 'bca_va',
        ]);

        $this->assertEquals(40, $subscription->max_students);
        $this->assertEquals(40, $subscription->maxStudents());
        $this->assertFalse($subscription->isUnlimitedStudents());
    }

    public function test_students_cannot_exceed_subscription_max_students_quota(): void
    {
        $teacher = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);

        $subscription = Subscription::factory()->paid(2)->create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'max_students' => 2, // Kuota dibatasi hanya 2 siswa
        ]);

        // Siswa 1 masuk -> Sukses
        $res1 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa Satu',
        ]);
        $res1->assertOk()->assertJsonPath('data.valid', true);

        // Siswa 2 masuk -> Sukses
        $res2 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa Dua',
        ]);
        $res2->assertOk()->assertJsonPath('data.valid', true);

        // Siswa 3 mencoba masuk -> Ditolak karena kuota penuh
        $res3 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa Tiga',
        ]);
        $res3->assertStatus(422)
            ->assertJsonPath('message', 'Kapasitas kuota siswa untuk paket ini (2 siswa) telah penuh. Silakan hubungi guru Anda untuk upgrade paket.');
    }

    public function test_returning_student_can_reenter_without_consuming_extra_quota(): void
    {
        $teacher = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);

        $subscription = Subscription::factory()->paid(2)->create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'max_students' => 1, // Hanya 1 kuota
        ]);

        // Siswa 1 masuk pertama kali
        $res1 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);
        $res1->assertOk();

        // Siswa 1 masuk kembali (misal reload/crash browser) -> Tetap boleh masuk
        $res2 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);
        $res2->assertOk();

        // Siswa baru lain mencoba masuk -> Ditolak
        $res3 = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siti Aminah',
        ]);
        $res3->assertStatus(422);
    }

    public function test_unlimited_plan_allows_any_number_of_students(): void
    {
        $teacher = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);
        $unlimitedPlan = PlanOption::factory()->create(['max_students' => null]);

        $subscription = Subscription::factory()->paid(2)->create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'plan_option_id' => $unlimitedPlan->id,
            'max_students' => null, // Unlimited
        ]);

        $this->assertTrue($subscription->isUnlimitedStudents());

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->postJson('/api/activation/verify', [
                'token' => $subscription->token,
                'student_name' => "Siswa Ke-{$i}",
            ]);
            $res->assertOk();
        }
    }

    public function test_school_model_supports_annual_subscription_status_and_quota(): void
    {
        $school = School::factory()->activeSubscription(800)->create();

        $this->assertEquals(800, $school->student_quota);
        $this->assertEquals(School::STATUS_ACTIVE, $school->subscription_status);
        $this->assertTrue($school->hasActiveSubscription());

        // Sekolah kadaluarsa
        $expiredSchool = School::factory()->create([
            'subscription_status' => School::STATUS_EXPIRED,
            'subscription_expires_at' => now()->subDay(),
        ]);
        $this->assertFalse($expiredSchool->hasActiveSubscription());
    }

    public function test_teacher_only_sees_one_time_plans_and_cannot_checkout_annual_plans(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);

        $hourlyPlan = PlanOption::factory()->create([
            'name' => 'Paket Per Jam',
            'billing_type' => PlanOption::BILLING_ONE_TIME,
        ]);

        $annualPlan = PlanOption::factory()->create([
            'name' => 'Lisensi Tahunan',
            'billing_type' => PlanOption::BILLING_ANNUAL_SCHOOL,
        ]);

        // Guru buka halaman paket -> hanya melihat paket per jam
        $response = $this->actingAs($teacher)->get(route('plans.index'));
        $response->assertOk()
            ->assertSee($hourlyPlan->name)
            ->assertDontSee($annualPlan->name);

        // Guru coba checkout paket tahunan -> dialihkan kembali
        $checkoutResponse = $this->actingAs($teacher)->get(route('subscriptions.checkout', $annualPlan));
        $checkoutResponse->assertRedirect(route('plans.index'))
            ->assertSessionHas('error');
    }

    public function test_school_admin_sees_both_annual_and_hourly_plans(): void
    {
        $school = School::factory()->create();
        $schoolAdmin = User::factory()->create([
            'role' => User::ROLE_SCHOOL,
            'school_id' => $school->id,
            'is_school_admin' => true,
        ]);

        $hourlyPlan = PlanOption::factory()->create([
            'name' => 'Paket Satuan Kelas',
            'billing_type' => PlanOption::BILLING_ONE_TIME,
        ]);

        $annualPlan = PlanOption::factory()->create([
            'name' => 'Paket Tahunan Institusi',
            'billing_type' => PlanOption::BILLING_ANNUAL_SCHOOL,
        ]);

        $response = $this->actingAs($schoolAdmin)->get(route('school.subscriptions.plans'));
        $response->assertOk()
            ->assertSee($hourlyPlan->name)
            ->assertSee($annualPlan->name);
    }

    public function test_trial_token_strictly_enforces_two_hour_session_after_scheduling(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $exam = ExamUrl::factory()->create(['user_id' => $teacher->id]);

        $trialPlan = PlanOption::factory()->create([
            'name' => 'Paket Trial 2 Jam',
            'duration_hours' => 2,
            'max_students' => 40,
        ]);

        $subscription = Subscription::create([
            'user_id' => $teacher->id,
            'exam_url_id' => $exam->id,
            'plan_option_id' => $trialPlan->id,
            'max_students' => 40,
            'order_id' => 'TRIAL-TEST1',
            'token' => 'TRIALTOKEN12345',
            'token_expired_at' => null,
            'scheduled_start_at' => null,
            'status' => 'paid',
            'payment_method' => 'trial_bonus',
            'amount' => 0,
            'paid_at' => now(),
        ]);

        // 1. Siswa mencoba aktivasi sebelum guru mengatur jadwal -> Ditolak
        $resBefore = $this->postJson('/api/activation/verify', [
            'token' => 'TRIALTOKEN12345',
            'student_name' => 'Siswa Percobaan',
        ]);
        $resBefore->assertStatus(422)
            ->assertJsonPath('message', 'Jadwal pelaksanaan ujian untuk token ini belum diatur oleh guru Anda.');

        // 2. Guru memulai ujian secara instan (start_now = 1) -> Aktif tepat 2 jam
        $this->actingAs($teacher)->post(route('subscriptions.update-schedule', $subscription), [
            'start_now' => 1,
        ])->assertRedirect();

        $subscription->refresh();
        $this->assertNotNull($subscription->scheduled_start_at);
        $this->assertNotNull($subscription->token_expired_at);
        $this->assertEquals(2, $subscription->scheduled_start_at->diffInHours($subscription->token_expired_at));

        // 3. Siswa mencoba aktivasi saat durasi 2 jam masih berjalan -> Sukses
        $resDuring = $this->postJson('/api/activation/verify', [
            'token' => 'TRIALTOKEN12345',
            'student_name' => 'Siswa Percobaan',
        ]);
        $resDuring->assertOk()->assertJsonPath('data.valid', true);

        // 4. Setelah 2 jam berlalu -> Token kedaluwarsa & ditolak
        $subscription->update([
            'scheduled_start_at' => now()->subHours(3),
            'scheduled_end_at' => now()->subHour(),
            'token_expired_at' => now()->subHour(),
        ]);

        $resAfter = $this->postJson('/api/activation/verify', [
            'token' => 'TRIALTOKEN12345',
            'student_name' => 'Siswa Terlambat',
        ]);
        $resAfter->assertStatus(422)
            ->assertJsonPath('message', 'Token sudah kedaluwarsa. Hubungi guru Anda.');
    }
}
