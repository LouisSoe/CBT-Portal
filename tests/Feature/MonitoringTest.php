<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Subscription, 2: ExamUrl}
     */
    private function guruDenganSesi(): array
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $guru->id]);
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'UTS Matematika']);

        return [$guru, $subscription, $examUrl];
    }

    private function buatSesi(Subscription $subscription, ExamUrl $examUrl, string $nama, string $status = 'masuk'): ActivationSession
    {
        return ActivationSession::factory()->create([
            'subscription_id' => $subscription->id,
            'exam_url_id' => $examUrl->id,
            'student_name' => $nama,
            'status' => $status,
            'completed_at' => $status === 'selesai' ? now() : null,
        ]);
    }

    // --- Akses --------------------------------------------------------------

    public function test_halaman_monitoring_dilindungi_autentikasi(): void
    {
        $this->get(route('monitoring.index'))->assertRedirect(route('login'));
    }

    public function test_guru_dapat_membuka_halaman_monitoring(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('monitoring.index'))
            ->assertOk()
            ->assertSee('Monitoring Ujian');
    }

    public function test_halaman_menjelaskan_keterbatasan_status(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('monitoring.index'))
            ->assertSee('bukan kehadiran langsung')
            ->assertSee('Google Form');
    }

    // --- Ringkasan ----------------------------------------------------------

    public function test_ringkasan_menghitung_status_dengan_benar(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();

        $this->buatSesi($subscription, $examUrl, 'Masuk A', 'masuk');
        $this->buatSesi($subscription, $examUrl, 'Masuk B', 'masuk');
        $this->buatSesi($subscription, $examUrl, 'Selesai A', 'selesai');
        $this->buatSesi($subscription, $examUrl, 'Kedaluwarsa A', 'kedaluwarsa');

        $this->actingAs($guru)
            ->get(route('monitoring.index'))
            ->assertViewHas('summary', function ($summary) {
                return $summary['total'] === 4
                    && $summary['masuk'] === 2
                    && $summary['selesai'] === 1
                    && $summary['kedaluwarsa'] === 1;
            });
    }

    // --- Isolasi data -------------------------------------------------------

    public function test_guru_hanya_melihat_sesi_miliknya(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa Saya');

        $lain = User::factory()->create();
        $subLain = Subscription::factory()->paid()->create(['user_id' => $lain->id]);
        $urlLain = ExamUrl::factory()->create(['user_id' => $lain->id]);
        $this->buatSesi($subLain, $urlLain, 'Siswa Orang Lain');

        $this->actingAs($guru)
            ->get(route('monitoring.index'))
            ->assertSee('Siswa Saya')
            ->assertDontSee('Siswa Orang Lain');
    }

    public function test_ringkasan_tidak_menghitung_sesi_guru_lain(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa Saya');

        $lain = User::factory()->create();
        $subLain = Subscription::factory()->paid()->create(['user_id' => $lain->id]);
        $urlLain = ExamUrl::factory()->create(['user_id' => $lain->id]);
        $this->buatSesi($subLain, $urlLain, 'Siswa Orang Lain');

        $this->actingAs($guru)
            ->get(route('monitoring.index'))
            ->assertViewHas('summary', fn ($s) => $s['total'] === 1);
    }

    // --- Filter -------------------------------------------------------------

    public function test_filter_berdasarkan_status(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Sedang Masuk', 'masuk');
        $this->buatSesi($subscription, $examUrl, 'Sudah Selesai', 'selesai');

        $this->actingAs($guru)
            ->get(route('monitoring.index', ['status' => 'selesai']))
            ->assertSee('Sudah Selesai')
            ->assertDontSee('Sedang Masuk');
    }

    public function test_filter_berdasarkan_url_ujian(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $urlLain = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Lain']);

        $this->buatSesi($subscription, $examUrl, 'Siswa Ujian A');
        $this->buatSesi($subscription, $urlLain, 'Siswa Ujian B');

        $this->actingAs($guru)
            ->get(route('monitoring.index', ['exam_url_id' => $urlLain->id]))
            ->assertSee('Siswa Ujian B')
            ->assertDontSee('Siswa Ujian A');
    }

    // --- Feed JSON ----------------------------------------------------------

    public function test_feed_json_mengembalikan_ringkasan_dan_sesi(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa Feed');

        $this->actingAs($guru)
            ->getJson(route('monitoring.feed'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total', 1)
            ->assertJsonPath('data.sessions.0.student_name', 'Siswa Feed')
            ->assertJsonPath('data.sessions.0.exam_name', 'UTS Matematika');
    }

    public function test_feed_dilindungi_autentikasi(): void
    {
        $this->getJson(route('monitoring.feed'))->assertUnauthorized();
    }

    // --- Akhiri sesi --------------------------------------------------------

    public function test_guru_dapat_mengakhiri_satu_sesi(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $sesi = $this->buatSesi($subscription, $examUrl, 'Siswa Satu');

        $this->actingAs($guru)
            ->post(route('monitoring.end-session', $sesi))
            ->assertRedirect(route('monitoring.index'))
            ->assertSessionHas('success');

        $sesi->refresh();
        $this->assertSame('selesai', $sesi->status);
        $this->assertNotNull($sesi->completed_at);
    }

    public function test_guru_tidak_dapat_mengakhiri_sesi_guru_lain(): void
    {
        $guru = User::factory()->create();
        $lain = User::factory()->create();
        $subLain = Subscription::factory()->paid()->create(['user_id' => $lain->id]);
        $urlLain = ExamUrl::factory()->create(['user_id' => $lain->id]);
        $sesi = $this->buatSesi($subLain, $urlLain, 'Siswa Orang Lain');

        $this->actingAs($guru)
            ->post(route('monitoring.end-session', $sesi))
            ->assertForbidden();

        $this->assertSame('masuk', $sesi->refresh()->status);
    }

    public function test_guru_dapat_mengakhiri_semua_sesi(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa A');
        $this->buatSesi($subscription, $examUrl, 'Siswa B');
        $this->buatSesi($subscription, $examUrl, 'Siswa C', 'selesai');

        $this->actingAs($guru)
            ->post(route('monitoring.end-all'))
            ->assertRedirect(route('monitoring.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, ActivationSession::where('status', 'masuk')->count());
        $this->assertSame(3, ActivationSession::where('status', 'selesai')->count());
    }

    public function test_akhiri_semua_tidak_menyentuh_sesi_guru_lain(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa Saya');

        $lain = User::factory()->create();
        $subLain = Subscription::factory()->paid()->create(['user_id' => $lain->id]);
        $urlLain = ExamUrl::factory()->create(['user_id' => $lain->id]);
        $sesiLain = $this->buatSesi($subLain, $urlLain, 'Siswa Orang Lain');

        $this->actingAs($guru)->post(route('monitoring.end-all'));

        $this->assertSame('masuk', $sesiLain->refresh()->status);
    }

    public function test_akhiri_semua_tanpa_sesi_memberi_info(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('monitoring.end-all'))
            ->assertSessionHas('info');
    }

    // --- Kedaluwarsa otomatis ----------------------------------------------

    public function test_sesi_ditandai_kedaluwarsa_saat_token_habis(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'token_expired_at' => now()->subHour(),
        ]);
        $examUrl = ExamUrl::factory()->create(['user_id' => $guru->id]);
        $sesi = $this->buatSesi($subscription, $examUrl, 'Siswa Kedaluwarsa');

        $this->actingAs($guru)->get(route('monitoring.index'));

        $this->assertSame('kedaluwarsa', $sesi->refresh()->status);
    }

    public function test_sesi_aktif_tidak_ikut_ditandai_kedaluwarsa(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $sesi = $this->buatSesi($subscription, $examUrl, 'Siswa Aktif');

        $this->actingAs($guru)->get(route('monitoring.index'));

        $this->assertSame('masuk', $sesi->refresh()->status);
    }

    // --- Log aktivitas ------------------------------------------------------

    public function test_halaman_log_aktivitas_dilindungi(): void
    {
        $this->get(route('activity-logs.index'))->assertRedirect(route('login'));
    }

    public function test_log_aktivitas_menampilkan_riwayat_guru(): void
    {
        $guru = User::factory()->create();
        ActivityLog::factory()->create([
            'user_id' => $guru->id,
            'action_type' => 'create_exam_url',
            'description' => 'Menambahkan URL ujian: UTS Matematika.',
        ]);

        $this->actingAs($guru)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Menambahkan URL ujian: UTS Matematika.');
    }

    public function test_log_aktivitas_tidak_menampilkan_milik_guru_lain(): void
    {
        $guru = User::factory()->create();
        $lain = User::factory()->create();

        ActivityLog::factory()->create([
            'user_id' => $lain->id,
            'description' => 'Aktivitas rahasia guru lain.',
        ]);

        $this->actingAs($guru)
            ->get(route('activity-logs.index'))
            ->assertDontSee('Aktivitas rahasia guru lain.');
    }

    // --- Dashboard ----------------------------------------------------------

    public function test_dashboard_menampilkan_ringkasan_nyata(): void
    {
        [$guru, $subscription, $examUrl] = $this->guruDenganSesi();
        $this->buatSesi($subscription, $examUrl, 'Siswa Dashboard');

        $this->actingAs($guru)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Siswa Dashboard')
            ->assertSee('TOKEN AKTIF')
            ->assertSee('URL UJIAN AKTIF');
    }

    public function test_dashboard_mengingatkan_bila_belum_siap(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Agar siswa bisa mulai ujian, lengkapi dua hal berikut');
    }
}
