<?php

namespace Tests\Feature;

use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\School;
use App\Models\Subscription;
use App\Models\TeacherSetting;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ExamSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private PlanOption $plan;

    private User $teacher;

    private User $schoolAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plan = PlanOption::create([
            'name' => 'Paket 2 Jam',
            'duration_hours' => 2,
            'price' => 25000,
            'is_active' => true,
        ]);

        $this->teacher = User::factory()->create();

        $school = School::factory()->create();

        $this->schoolAdmin = User::factory()->schoolAdmin($school->id)->create();
    }

    public function test_checkout_view_displays_schedule_picker_and_prefills_date(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get(route('subscriptions.checkout', ['plan' => $this->plan, 'date' => '2026-12-15']));

        $response->assertOk();
        $response->assertSee('2026-12-15');
        $response->assertSee('JADWAL PELAKSANAAN UJIAN', false);
        $response->assertSee('Durasi 2 Jam', false);
    }

    public function test_checkout_validates_schedule_time_cannot_be_in_the_past(): void
    {
        $response = $this->actingAs($this->teacher)
            ->post(route('subscriptions.store', $this->plan), [
                'payment_method' => 'bca_va',
                'scheduled_date' => now()->subDays(2)->format('Y-m-d'),
                'start_time' => '08:00',
            ]);

        $response->assertSessionHasErrors(['start_time']);
    }

    public function test_user_can_purchase_scheduled_exam_and_end_time_is_automatically_calculated(): void
    {
        $mockMidtrans = Mockery::mock(MidtransService::class);
        $mockMidtrans->shouldReceive('createCharge')
            ->once()
            ->andReturn([
                'va_numbers' => [['va_number' => '12345678901']],
            ]);
        $this->app->instance(MidtransService::class, $mockMidtrans);

        $futureDate = now()->addDays(5)->format('Y-m-d');
        $startTime = '09:30';

        $response = $this->actingAs($this->teacher)
            ->post(route('subscriptions.store', $this->plan), [
                'payment_method' => 'bca_va',
                'scheduled_date' => $futureDate,
                'start_time' => $startTime,
            ]);

        $response->assertRedirect();

        $subscription = Subscription::latest('id')->first();
        $this->assertNotNull($subscription);
        $this->assertEquals("{$futureDate} 09:30:00", $subscription->scheduled_start_at->format('Y-m-d H:i:s'));
        // 2 jam setelah 09:30 adalah 11:30
        $this->assertEquals("{$futureDate} 11:30:00", $subscription->scheduled_end_at->format('Y-m-d H:i:s'));
    }

    public function test_school_admin_can_also_purchase_scheduled_exam(): void
    {
        $mockMidtrans = Mockery::mock(MidtransService::class);
        $mockMidtrans->shouldReceive('createCharge')
            ->once()
            ->andReturn([
                'va_numbers' => [['va_number' => '99887766554']],
            ]);
        $this->app->instance(MidtransService::class, $mockMidtrans);

        $futureDate = now()->addDays(3)->format('Y-m-d');

        $response = $this->actingAs($this->schoolAdmin)
            ->post(route('school.subscriptions.store', $this->plan), [
                'payment_method' => 'bri_va',
                'scheduled_date' => $futureDate,
                'start_time' => '13:00',
            ]);

        $response->assertRedirect();

        $subscription = Subscription::latest('id')->first();
        $this->assertEquals($this->schoolAdmin->id, $subscription->user_id);
        $this->assertEquals("{$futureDate} 13:00:00", $subscription->scheduled_start_at->format('Y-m-d H:i:s'));
        // 2 jam setelah 13:00 adalah 15:00
        $this->assertEquals("{$futureDate} 15:00:00", $subscription->scheduled_end_at->format('Y-m-d H:i:s'));
    }

    public function test_when_scheduled_subscription_is_paid_token_expired_at_matches_scheduled_end_at(): void
    {
        $scheduledStart = now()->addDays(2)->setTime(8, 0);
        $scheduledEnd = $scheduledStart->copy()->addHours(2);

        $subscription = Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-TESTSCHED1',
            'status' => 'pending',
            'payment_method' => 'bca_va',
            'amount' => 25000,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
        ]);

        /** @var SubscriptionService $service */
        $service = app(SubscriptionService::class);
        $service->handlePaymentNotification([
            'order_id' => 'PORTAL-TESTSCHED1',
            'transaction_status' => 'settlement',
        ]);

        $subscription->refresh();
        $this->assertTrue($subscription->isPaid());
        $this->assertNotNull($subscription->token);
        $this->assertEquals($scheduledEnd->format('Y-m-d H:i:s'), $subscription->token_expired_at->format('Y-m-d H:i:s'));
    }

    public function test_student_cannot_activate_token_before_scheduled_start_time(): void
    {
        // Ujian dijadwalkan besok jam 08:00 sampai 10:00
        $scheduledStart = now()->addDay()->setTime(8, 0);
        $scheduledEnd = $scheduledStart->copy()->addHours(2);

        $subscription = Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-NOTYET1',
            'status' => 'paid',
            'token' => 'SCHEDULEDTOKEN1234567890123456',
            'token_expired_at' => $scheduledEnd,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $url = ExamUrl::create([
            'user_id' => $this->teacher->id,
            'exam_name' => 'Ujian Fisika',
            'url' => 'https://forms.google.com/test',
            'is_active' => true,
        ]);

        TeacherSetting::create([
            'user_id' => $this->teacher->id,
            'active_exam_url_id' => $url->id,
        ]);

        $response = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['token']);
        $this->assertStringContainsString('Ujian belum dimulai. Jadwal ujian:', $response->json('errors.token.0'));
    }

    public function test_student_can_activate_token_when_scheduled_start_time_has_arrived(): void
    {
        // Ujian dijadwalkan mulai 10 menit yang lalu, selesai dalam 1 jam 50 menit
        $scheduledStart = now()->subMinutes(10);
        $scheduledEnd = now()->addMinutes(110);

        $subscription = Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-ACTIVE1',
            'status' => 'paid',
            'token' => 'ACTIVEEXAMTOKEN123456789012345',
            'token_expired_at' => $scheduledEnd,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $url = ExamUrl::create([
            'user_id' => $this->teacher->id,
            'exam_name' => 'Ujian Kimia',
            'url' => 'https://forms.google.com/test-kimia',
            'is_active' => true,
        ]);

        TeacherSetting::create([
            'user_id' => $this->teacher->id,
            'active_exam_url_id' => $url->id,
        ]);

        $response = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Ani Wijaya',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.student_name', 'Ani Wijaya')
            ->assertJsonPath('data.exam_name', 'Ujian Kimia')
            ->assertJsonPath('data.redirect_url', 'https://forms.google.com/test-kimia');
    }

    public function test_guru_and_school_admin_can_view_calendar_schedule(): void
    {
        $scheduledStart = now()->addDays(2)->setTime(10, 0);
        $scheduledEnd = $scheduledStart->copy()->addHours(2);

        Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-CAL1',
            'status' => 'paid',
            'token' => 'CALENDARTOKEN12345678901234567',
            'token_expired_at' => $scheduledEnd,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        // Guru buka jadwal
        $guruResponse = $this->actingAs($this->teacher)->get(route('schedules.index'));
        $guruResponse->assertOk();
        $guruResponse->assertSee('Jadwal Ujian');
        $guruResponse->assertSee('Paket 2 Jam');

        // School Admin buka jadwal sekolah
        Subscription::create([
            'user_id' => $this->schoolAdmin->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-CALSCHOOL1',
            'status' => 'paid',
            'token' => 'SCHOOLCALTOKEN1234567890123456',
            'token_expired_at' => $scheduledEnd,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $schoolResponse = $this->actingAs($this->schoolAdmin)->get(route('school.schedules.index'));
        $schoolResponse->assertOk();
        $schoolResponse->assertSee('Jadwal Ujian Sekolah');
    }

    public function test_calendar_displays_subscription_with_active_token_even_without_scheduled_start_at(): void
    {
        // Langganan dengan token aktif tapi tanpa scheduled_start_at
        Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'order_id' => 'PORTAL-ACTIVE-NO-SCHED',
            'status' => 'paid',
            'token' => 'ACTIVETOKENNOEXPLICITSCHEDULE12',
            'paid_at' => now(),
            'token_expired_at' => now()->addHours(2),
            'scheduled_start_at' => null,
            'scheduled_end_at' => null,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $response = $this->actingAs($this->teacher)->get(route('schedules.index'));
        $response->assertOk();
        $response->assertSee('Paket 2 Jam');
        $response->assertSee('1 Ujian Bulan Ini');
        // Memastikan grid 7 kolom terdefinisi
        $response->assertSee('calendar-days-grid');
        $response->assertSee('repeat(7, 1fr)');
    }

    public function test_calendar_displays_exam_name_and_url_instead_of_package_and_allows_copying_token(): void
    {
        $examUrl = ExamUrl::factory()->create([
            'user_id' => $this->teacher->id,
            'exam_name' => 'Penilaian Harian Matematika Diskrit',
            'url' => 'https://quiz.example.com/diskrit-2026',
        ]);

        $scheduledStart = now()->addDays(1)->setTime(9, 0);
        $scheduledEnd = $scheduledStart->copy()->addHours(2);

        Subscription::create([
            'user_id' => $this->teacher->id,
            'plan_option_id' => $this->plan->id,
            'exam_url_id' => $examUrl->id,
            'order_id' => 'PORTAL-DISKRIT-1',
            'status' => 'paid',
            'token' => 'TOKENMATEMATIKADISKRIT12345678',
            'token_expired_at' => $scheduledEnd,
            'scheduled_start_at' => $scheduledStart,
            'scheduled_end_at' => $scheduledEnd,
            'payment_method' => 'bca_va',
            'amount' => 25000,
        ]);

        $response = $this->actingAs($this->teacher)->get(route('schedules.index'));
        $response->assertOk();

        // Judul menampilkan nama ujian
        $response->assertSee('Penilaian Harian Matematika Diskrit');
        // URL soal menampilkan url langsung
        $response->assertSee('https://quiz.example.com/diskrit-2026');
        // Ada tombol atau fungsi salin token
        $response->assertSee('copyScheduleToken');
        $response->assertSee('Salin');
        // Teks "Token Aktif" dan "Sedang Berlangsung" tidak boleh tampil
        $response->assertDontSee('Token Aktif');
        $response->assertDontSee('Sedang Berlangsung');
        // Menandai tanggal apakah lampau atau bukan
        $response->assertSee('data-is-past="', false);
    }
}
