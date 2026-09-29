<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivationSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sesi_baru_dibuat_setiap_verifikasi(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $user->id]);
        $examUrl = ExamUrl::factory()->create(['user_id' => $user->id]);

        // Siswa yang sama masuk dua kali -> selalu sesi baru.
        ActivationSession::factory()->create([
            'subscription_id' => $subscription->id,
            'exam_url_id' => $examUrl->id,
            'student_name' => 'Siswa Satu',
        ]);
        ActivationSession::factory()->create([
            'subscription_id' => $subscription->id,
            'exam_url_id' => $examUrl->id,
            'student_name' => 'Siswa Satu',
        ]);

        $this->assertSame(
            2,
            ActivationSession::where('student_name', 'Siswa Satu')->count()
        );
    }

    public function test_token_sama_dipakai_banyak_siswa(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $user->id]);
        $examUrl = ExamUrl::factory()->create(['user_id' => $user->id]);

        foreach (['Siswa A', 'Siswa B', 'Siswa C'] as $nama) {
            ActivationSession::factory()->create([
                'subscription_id' => $subscription->id,
                'exam_url_id' => $examUrl->id,
                'student_name' => $nama,
                'token_used' => $subscription->token,
            ]);
        }

        $this->assertCount(3, $subscription->activationSessions);
        $this->assertSame(
            1,
            ActivationSession::distinct()->count('token_used')
        );
    }

    public function test_status_default_masuk_dan_durasi_null(): void
    {
        $session = ActivationSession::factory()->create();

        $this->assertSame('masuk', $session->status);
        $this->assertNull($session->completed_at);
        $this->assertNull($session->durationInSeconds());
    }

    public function test_sesi_selesai_mencatat_durasi(): void
    {
        $session = ActivationSession::factory()->completed()->create();

        $this->assertSame('selesai', $session->status);
        $this->assertSame(2700, $session->durationInSeconds());
    }

    public function test_scope_status(): void
    {
        ActivationSession::factory()->create();
        ActivationSession::factory()->completed()->create();

        $this->assertSame(1, ActivationSession::status('masuk')->count());
        $this->assertSame(1, ActivationSession::status('selesai')->count());
    }

    public function test_snapshot_exam_url_disimpan_per_sesi(): void
    {
        $user = User::factory()->create();
        $urlLama = ExamUrl::factory()->create(['user_id' => $user->id]);

        $session = ActivationSession::factory()->create(['exam_url_id' => $urlLama->id]);

        $this->assertTrue($session->examUrl->is($urlLama));
        $this->assertSame($urlLama->id, $session->fresh()->exam_url_id);
    }

    public function test_mempertahankan_sesi_saat_url_ujian_dihapus(): void
    {
        $session = ActivationSession::factory()->create();
        $sessionId = $session->id;

        $session->examUrl->delete();

        $this->assertDatabaseHas('activation_sessions', [
            'id' => $sessionId,
            'exam_url_id' => null,
        ]);
    }

    public function test_sesi_terhapus_saat_subscription_dihapus(): void
    {
        $session = ActivationSession::factory()->create();
        $subscription = $session->subscription;

        $subscription->delete();

        $this->assertDatabaseMissing('activation_sessions', ['id' => $session->id]);
    }

    public function test_activity_log_tercatat_untuk_guru(): void
    {
        $user = User::factory()->create();

        $log = ActivityLog::factory()->create([
            'user_id' => $user->id,
            'action_type' => 'set_exam_url',
            'description' => 'Mengaktifkan URL ujian UTS Matematika.',
        ]);

        $this->assertTrue($log->user->is($user));
        $this->assertCount(1, $user->activityLogs);
    }
}
