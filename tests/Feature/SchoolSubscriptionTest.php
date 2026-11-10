<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\School;
use App\Models\Subscription;
use App\Models\TeacherSetting;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SchoolSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_bisa_melihat_daftar_paket_dan_checkout(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $plan = PlanOption::factory()->create(['is_active' => true]);

        $responsePlans = $this->actingAs($admin)->get(route('school.subscriptions.plans'));
        $responsePlans->assertOk()
            ->assertSee($plan->name)
            ->assertSee('Beli Token untuk Guru');

        $responseCheckout = $this->actingAs($admin)->get(route('school.subscriptions.checkout', $plan));
        $responseCheckout->assertOk()
            ->assertSee($plan->name);
    }

    public function test_school_admin_bisa_membuat_pesanan_token(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $plan = PlanOption::factory()->create(['is_active' => true, 'price' => 50000]);

        $mockMidtrans = Mockery::mock(MidtransService::class);
        $mockMidtrans->shouldReceive('createCharge')
            ->once()
            ->andReturn([
                'va_numbers' => [['va_number' => '12345678901']],
                'transaction_status' => 'pending',
            ]);
        $this->app->instance(MidtransService::class, $mockMidtrans);

        $response = $this->actingAs($admin)->post(route('school.subscriptions.store', $plan), [
            'payment_method' => 'bca_va',
        ]);

        $subscription = Subscription::latest('id')->first();
        $this->assertNotNull($subscription);
        $this->assertEquals($admin->id, $subscription->user_id);
        $this->assertNull($subscription->assigned_to_user_id);

        $response->assertRedirect(route('school.subscriptions.show', $subscription->order_id));
    }

    public function test_school_admin_bisa_mengassign_token_ke_guru_sekolah_sendiri(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $admin->id,
            'plan_option_id' => $plan->id,
            'status' => 'paid',
            'token' => 'SCHOOLEXAM1',
            'token_expired_at' => now()->addHours(2),
        ]);

        $response = $this->actingAs($admin)->post(route('school.subscriptions.assign', $subscription), [
            'assigned_to_user_id' => $teacher->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'assigned_to_user_id' => $teacher->id,
        ]);
        $this->assertTrue($subscription->refresh()->isPurchasedBySchool());
        $this->assertEquals($teacher->id, $subscription->effectiveUser()->id);
    }

    public function test_school_admin_tidak_bisa_assign_token_ke_guru_sekolah_lain(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $teacherB = User::factory()->teacherOfSchool($schoolB->id)->create();
        $plan = PlanOption::factory()->create();

        $subscription = Subscription::factory()->create([
            'user_id' => $adminA->id,
            'plan_option_id' => $plan->id,
            'status' => 'paid',
            'token' => 'SCHOOLEXAM2',
            'token_expired_at' => now()->addHours(2),
        ]);

        $response = $this->actingAs($adminA)->post(route('school.subscriptions.assign', $subscription), [
            'assigned_to_user_id' => $teacherB->id,
        ]);

        $response->assertSessionHasErrors('assigned_to_user_id');
        $this->assertNull($subscription->refresh()->assigned_to_user_id);
    }

    public function test_siswa_bisa_masuk_ujian_dengan_token_yang_diassign_ke_guru(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        // Buat exam URL aktif milik guru
        $examUrl = ExamUrl::factory()->create([
            'user_id' => $teacher->id,
            'school_id' => $school->id,
            'exam_name' => 'Biologi Kelas X',
            'url' => 'https://forms.google.com/biologi-x',
            'is_active' => true,
        ]);

        TeacherSetting::create([
            'user_id' => $teacher->id,
            'active_exam_url_id' => $examUrl->id,
        ]);

        // Token dibeli admin sekolah, lalu diassign ke guru
        Subscription::factory()->create([
            'user_id' => $admin->id,
            'assigned_to_user_id' => $teacher->id,
            'plan_option_id' => $plan->id,
            'status' => 'paid',
            'token' => 'GURUBIOLOGI1',
            'token_expired_at' => now()->addHours(2),
        ]);

        $response = $this->postJson('/api/activation/verify', [
            'token' => 'GURUBIOLOGI1',
            'student_name' => 'Rina Siswi',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.exam_name', 'Biologi Kelas X')
            ->assertJsonPath('data.redirect_url', 'https://forms.google.com/biologi-x');

        $this->assertDatabaseHas('activation_sessions', [
            'student_name' => 'Rina Siswi',
            'token_used' => 'GURUBIOLOGI1',
            'exam_url_id' => $examUrl->id,
        ]);
    }

    public function test_school_admin_bisa_mengaitkan_ujian_sekolah_langsung_ke_token(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        $schoolExam = ExamUrl::factory()->create([
            'school_id' => $school->id,
            'exam_name' => 'UAS Terpusat Sekolah',
            'url' => 'https://forms.google.com/uas-sekolah',
            'is_active' => true,
        ]);

        $subscription = Subscription::factory()->create([
            'user_id' => $admin->id,
            'plan_option_id' => $plan->id,
            'status' => 'paid',
            'token' => 'UASBERSAMA1',
            'token_expired_at' => now()->addHours(2),
        ]);

        $response = $this->actingAs($admin)->post(route('school.subscriptions.assign', $subscription), [
            'assigned_to_user_id' => $teacher->id,
            'exam_url_id' => $schoolExam->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'assigned_to_user_id' => $teacher->id,
            'exam_url_id' => $schoolExam->id,
        ]);

        // Siswa memasukkan token langsung diarahkan ke UAS Terpusat Sekolah
        $responseVerify = $this->postJson('/api/activation/verify', [
            'token' => 'UASBERSAMA1',
            'student_name' => 'Siswa UAS',
        ]);

        $responseVerify->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.exam_name', 'UAS Terpusat Sekolah')
            ->assertJsonPath('data.redirect_url', 'https://forms.google.com/uas-sekolah');
    }

    public function test_guru_bisa_melihat_token_yang_diberikan_sekolah(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        Subscription::factory()->create([
            'user_id' => $admin->id,
            'assigned_to_user_id' => $teacher->id,
            'plan_option_id' => $plan->id,
            'status' => 'paid',
            'token' => 'TOKENGURUSEKOLAH',
            'token_expired_at' => now()->addHours(3),
        ]);

        $response = $this->actingAs($teacher)->get(route('subscriptions.index'));
        $response->assertOk()
            ->assertSee('TOKENGURUSEKOLAH')
            ->assertSee('Dari Sekolah');
    }
}
