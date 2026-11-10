<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\School;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolMonitoringAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_dapat_melihat_monitoring_sesi_sekolahnya(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $teacherA = User::factory()->teacherOfSchool($schoolA->id)->create();
        $teacherB = User::factory()->teacherOfSchool($schoolB->id)->create();

        $plan = PlanOption::factory()->create();

        $subA = Subscription::factory()->create(['user_id' => $teacherA->id, 'plan_option_id' => $plan->id]);
        $subB = Subscription::factory()->create(['user_id' => $teacherB->id, 'plan_option_id' => $plan->id]);

        $examUrlA = ExamUrl::factory()->create(['school_id' => $schoolA->id, 'exam_name' => 'Ujian Siswa A']);
        $examUrlB = ExamUrl::factory()->create(['school_id' => $schoolB->id, 'exam_name' => 'Ujian Siswa B']);

        $sessionA = ActivationSession::factory()->create([
            'subscription_id' => $subA->id,
            'exam_url_id' => $examUrlA->id,
            'student_name' => 'Siswa Sekolah A',
            'status' => 'masuk',
        ]);

        $sessionB = ActivationSession::factory()->create([
            'subscription_id' => $subB->id,
            'exam_url_id' => $examUrlB->id,
            'student_name' => 'Siswa Sekolah B',
            'status' => 'masuk',
        ]);

        $response = $this->actingAs($adminA)->get(route('school.monitoring.index'));

        $response->assertOk()
            ->assertSee('Siswa Sekolah A')
            ->assertDontSee('Siswa Sekolah B');
    }

    public function test_school_admin_dapat_mengakhiri_sesi_siswa(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        $sub = Subscription::factory()->create(['user_id' => $teacher->id, 'plan_option_id' => $plan->id]);
        $session = ActivationSession::factory()->create([
            'subscription_id' => $sub->id,
            'student_name' => 'Ahmad Dani',
            'status' => 'masuk',
        ]);

        $response = $this->actingAs($admin)->post(route('school.monitoring.end-session', $session));

        $response->assertRedirect();
        $this->assertEquals('selesai', $session->fresh()->status);
        $this->assertNotNull($session->fresh()->completed_at);
    }

    public function test_school_admin_tidak_bisa_mengakhiri_sesi_sekolah_lain(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $adminA = User::factory()->schoolAdmin($schoolA->id)->create();
        $teacherB = User::factory()->teacherOfSchool($schoolB->id)->create();
        $plan = PlanOption::factory()->create();

        $subB = Subscription::factory()->create(['user_id' => $teacherB->id, 'plan_option_id' => $plan->id]);
        $sessionB = ActivationSession::factory()->create([
            'subscription_id' => $subB->id,
            'student_name' => 'Siswa Luar',
            'status' => 'masuk',
        ]);

        $response = $this->actingAs($adminA)->post(route('school.monitoring.end-session', $sessionB));
        $response->assertForbidden();
    }

    public function test_school_admin_dapat_mengakhiri_semua_sesi(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create();
        $plan = PlanOption::factory()->create();

        $sub = Subscription::factory()->create(['user_id' => $teacher->id, 'plan_option_id' => $plan->id]);

        $session1 = ActivationSession::factory()->create([
            'subscription_id' => $sub->id,
            'student_name' => 'Siswa 1',
            'status' => 'masuk',
        ]);

        $session2 = ActivationSession::factory()->create([
            'subscription_id' => $sub->id,
            'student_name' => 'Siswa 2',
            'status' => 'masuk',
        ]);

        $response = $this->actingAs($admin)->post(route('school.monitoring.end-all'));
        $response->assertRedirect();

        $this->assertEquals('selesai', $session1->fresh()->status);
        $this->assertEquals('selesai', $session2->fresh()->status);
    }

    public function test_school_admin_dapat_export_rekap_kehadiran_csv(): void
    {
        $school = School::factory()->create(['slug' => 'smk-test']);
        $admin = User::factory()->schoolAdmin($school->id)->create();
        $teacher = User::factory()->teacherOfSchool($school->id)->create(['full_name' => 'Guru Pengawas']);
        $plan = PlanOption::factory()->create();
        $sub = Subscription::factory()->create(['user_id' => $teacher->id, 'plan_option_id' => $plan->id]);

        $examUrl = ExamUrl::factory()->create([
            'school_id' => $school->id,
            'exam_name' => 'Ujian Akhir Semester',
        ]);

        ActivationSession::factory()->create([
            'subscription_id' => $sub->id,
            'exam_url_id' => $examUrl->id,
            'student_name' => 'Siswa Ekspor',
            'token_used' => 'TOK123',
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('school.reports.attendance.export'));

        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('content-type') ?? '', 'text/csv'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Nama Siswa', $content);
        $this->assertStringContainsString('Siswa Ekspor', $content);
        $this->assertStringContainsString('TOK123', $content);
        $this->assertStringContainsString('Guru Pengawas', $content);
    }
}
