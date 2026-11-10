<?php

namespace Tests\Feature;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\TeacherSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivationApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Siapkan guru dengan token aktif dan URL ujian aktif.
     *
     * @return array{0: User, 1: Subscription, 2: ExamUrl}
     */
    private function siapkan(?string $examUrl = 'https://docs.google.com/forms/d/e/abc/viewform'): array
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid(3)->create(['user_id' => $guru->id]);
        $url = ExamUrl::factory()->create(['user_id' => $guru->id, 'url' => $examUrl]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $url->id]);

        return [$guru, $subscription, $url];
    }

    // --- Verifikasi berhasil ------------------------------------------------

    public function test_token_valid_mengembalikan_url_ujian(): void
    {
        [, $subscription, $url] = $this->siapkan();

        $response = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.student_name', 'Budi Santoso')
            ->assertJsonPath('data.redirect_url', $url->url)
            ->assertJsonPath('data.exam_name', $url->exam_name);

        $this->assertNotNull($response->json('data.session_id'));
        $this->assertGreaterThan(0, $response->json('data.remaining_seconds'));
    }

    public function test_verifikasi_mengembalikan_info_batas_pelanggaran_ujian(): void
    {
        [, $subscription, $url] = $this->siapkan();
        $url->update(['max_violations' => 2]);

        $response = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi Santoso',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.max_violations', 2)
            ->assertJsonPath('data.has_violation_limit', true);
    }

    public function test_verifikasi_membuat_baris_sesi_baru(): void
    {
        [, $subscription] = $this->siapkan();

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertOk();

        $this->assertDatabaseCount('activation_sessions', 1);
        $this->assertDatabaseHas('activation_sessions', [
            'subscription_id' => $subscription->id,
            'student_name' => 'Budi',
            'status' => 'masuk',
        ]);
    }

    public function test_token_sama_dipakai_banyak_siswa(): void
    {
        [, $subscription] = $this->siapkan();

        foreach (['Siswa A', 'Siswa B', 'Siswa C'] as $nama) {
            $this->postJson('/api/activation/verify', [
                'token' => $subscription->token,
                'student_name' => $nama,
            ])->assertOk();
        }

        $this->assertDatabaseCount('activation_sessions', 3);
    }

    public function test_siswa_sama_masuk_dua_kali_membuat_sesi_terpisah(): void
    {
        [, $subscription] = $this->siapkan();

        $this->postJson('/api/activation/verify', ['token' => $subscription->token, 'student_name' => 'Budi'])->assertOk();
        $this->postJson('/api/activation/verify', ['token' => $subscription->token, 'student_name' => 'Budi'])->assertOk();

        $this->assertSame(2, ActivationSession::where('student_name', 'Budi')->count());
    }

    public function test_token_di_luar_database_ditolak(): void
    {
        $this->siapkan();

        $this->postJson('/api/activation/verify', [
            'token' => 'TOKENTIDAKADA1234567890ABCDEFGH',
            'student_name' => 'Budi',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertDatabaseCount('activation_sessions', 0);
    }

    public function test_token_belum_dibayar_ditolak(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->create(['user_id' => $guru->id, 'status' => 'pending']);
        $url = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $url->id]);

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token ?? 'TIDAKADATOKEN',
            'student_name' => 'Budi',
        ])->assertStatus(422);

        $this->assertDatabaseCount('activation_sessions', 0);
    }

    public function test_token_kedaluwarsa_ditolak_dan_status_diubah(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->expired()->create(['user_id' => $guru->id]);
        $url = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $url->id]);

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Token sudah kedaluwarsa. Hubungi guru Anda.');

        $this->assertSame('expired', $subscription->refresh()->status);
    }

    public function test_guru_belum_atur_url_ujian_ditolak(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $guru->id]);

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Guru belum mengatur URL ujian. Silakan hubungi guru Anda.');
    }

    public function test_url_ujian_yang_dinonaktifkan_tidak_dipakai(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $guru->id]);
        $url = ExamUrl::factory()->inactive()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $url->id]);

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertStatus(422);
    }

    // --- Validasi -----------------------------------------------------------

    public function test_token_wajib_diisi(): void
    {
        $this->postJson('/api/activation/verify', ['student_name' => 'Budi'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('token');
    }

    public function test_nama_siswa_wajib_diisi(): void
    {
        [, $subscription] = $this->siapkan();

        $this->postJson('/api/activation/verify', ['token' => $subscription->token])
            ->assertStatus(422)
            ->assertJsonValidationErrors('student_name');
    }

    public function test_token_di_trim_dan_di_uppercase(): void
    {
        [, $subscription] = $this->siapkan();

        $this->postJson('/api/activation/verify', [
            'token' => '  '.strtolower($subscription->token).'  ',
            'student_name' => 'Budi',
        ])->assertOk();
    }

    // --- Snapshot URL -------------------------------------------------------

    public function test_sesi_menyimpan_snapshot_url_saat_verifikasi(): void
    {
        [, $subscription, $urlLama] = $this->siapkan();

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertOk();

        $sesi = ActivationSession::firstOrFail();
        $this->assertSame($urlLama->id, $sesi->exam_url_id);
    }

    public function test_ganti_url_tidak_mengubah_sesi_lama_tapi_sesi_baru_dapat_url_baru(): void
    {
        $guru = User::factory()->create();
        $subscription = Subscription::factory()->paid()->create(['user_id' => $guru->id]);
        $urlLama = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Lama']);
        $urlBaru = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Baru']);
        $setting = TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $urlLama->id]);

        // Siswa pertama masuk -> URL lama.
        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa Lama',
        ])->assertJsonPath('data.redirect_url', $urlLama->url);

        // Guru mengganti URL di tengah ujian.
        $setting->update(['active_exam_url_id' => $urlBaru->id]);

        // Sesi lama tetap menunjuk URL lama.
        $this->assertSame($urlLama->id, ActivationSession::where('student_name', 'Siswa Lama')->first()->exam_url_id);

        // Siswa yang memasukkan token ulang mendapat URL baru.
        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Siswa Baru',
        ])->assertJsonPath('data.redirect_url', $urlBaru->url);
    }

    // --- Selesai ------------------------------------------------------------

    public function test_siswa_dapat_menandai_sesi_selesai(): void
    {
        [, $subscription] = $this->siapkan();

        $sessionId = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->json('data.session_id');

        $this->postJson('/api/activation/complete', ['session_id' => $sessionId])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $sesi = ActivationSession::findOrFail($sessionId);
        $this->assertNotNull($sesi->completed_at);
        $this->assertSame('selesai', $sesi->status);
    }

    public function test_menandai_selesai_dua_kali_tidak_bermasalah(): void
    {
        [, $subscription] = $this->siapkan();

        $sessionId = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->json('data.session_id');

        $this->postJson('/api/activation/complete', ['session_id' => $sessionId])->assertOk();
        $this->postJson('/api/activation/complete', ['session_id' => $sessionId])->assertOk();

        $this->assertDatabaseCount('activation_sessions', 1);
    }

    public function test_selesai_dengan_sesi_tidak_ada_ditolak(): void
    {
        $this->postJson('/api/activation/complete', ['session_id' => 99999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('session_id');
    }

    // --- Log aktivitas ------------------------------------------------------

    public function test_verifikasi_dan_selesai_tercatat_di_log_guru(): void
    {
        [$guru, $subscription] = $this->siapkan();

        $sessionId = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->json('data.session_id');

        $this->postJson('/api/activation/complete', ['session_id' => $sessionId]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $guru->id,
            'action_type' => 'student_activated',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $guru->id,
            'action_type' => 'student_completed',
        ]);
        $this->assertSame(2, ActivityLog::where('user_id', $guru->id)->count());
    }

    // --- Info sesi ----------------------------------------------------------

    public function test_sesi_mencatat_ip_dan_user_agent(): void
    {
        [, $subscription] = $this->siapkan();

        $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ])->assertOk();

        $sesi = ActivationSession::firstOrFail();
        $this->assertNotNull($sesi->ip_address);
        $this->assertNotNull($sesi->user_agent);
    }

    public function test_token_tidak_diikat_ke_perangkat(): void
    {
        // Skema tidak boleh punya device_id; token bebas dipakai siapa pun.
        $this->assertFalse(
            Schema::hasColumn('subscriptions', 'device_id')
        );

        [, $subscription] = $this->siapkan();

        // Dua permintaan dari "perangkat" berbeda tetap diterima.
        $this->postJson('/api/activation/verify', ['token' => $subscription->token, 'student_name' => 'A'])->assertOk();
        $this->postJson('/api/activation/verify', ['token' => $subscription->token, 'student_name' => 'B'])->assertOk();

        $this->assertDatabaseCount('activation_sessions', 2);
    }

    // --- Zona waktu ---------------------------------------------------------

    public function test_zona_waktu_aplikasi_adalah_wib(): void
    {
        // Label "WIB" di seluruh tampilan bergantung pada ini.
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', date_default_timezone_get());
    }

    public function test_kedaluwarsa_dihitung_dalam_zona_waktu_aplikasi(): void
    {
        $guru = User::factory()->create();
        $url = ExamUrl::factory()->create(['user_id' => $guru->id]);
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $url->id]);

        // Token yang baru saja kedaluwarsa (1 detik lalu).
        $kedaluwarsa = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'token_expired_at' => now()->subSecond(),
        ]);

        $this->postJson('/api/activation/verify', [
            'token' => $kedaluwarsa->token,
            'student_name' => 'Budi',
        ])->assertStatus(422);

        // Token yang baru akan kedaluwarsa (1 menit lagi) tetap diterima.
        $masihValid = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'token_expired_at' => now()->addMinute(),
        ]);

        $this->postJson('/api/activation/verify', [
            'token' => $masihValid->token,
            'student_name' => 'Budi',
        ])->assertOk();
    }

    // --- Skema 1 Token = 1 URL Ujian ---------------------------------------

    public function test_token_terikat_ke_url_ujian_mengarahkan_ke_url_tersebut(): void
    {
        $guru = User::factory()->create();
        $urlA = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Matematika']);
        $urlB = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'IPA']);

        // TeacherSetting mengarah ke IPA
        TeacherSetting::create(['user_id' => $guru->id, 'active_exam_url_id' => $urlB->id]);

        // Subscription dipasangkan ke Matematika
        $subscription = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'exam_url_id' => $urlA->id,
        ]);

        $response = $this->postJson('/api/activation/verify', [
            'token' => $subscription->token,
            'student_name' => 'Budi',
        ]);

        // Harus mengarah ke Matematika (urlA), bukan IPA (urlB)
        $response->assertOk()
            ->assertJsonPath('data.redirect_url', $urlA->url)
            ->assertJsonPath('data.exam_name', 'Matematika');
    }

    public function test_dua_token_berbeda_mengarahkan_ke_ujian_masing_masing_secara_bersamaan(): void
    {
        $guru = User::factory()->create();
        $urlMatematika = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Matematika']);
        $urlBahasa = ExamUrl::factory()->create(['user_id' => $guru->id, 'exam_name' => 'Ujian Bahasa']);

        $tokenMatematika = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'exam_url_id' => $urlMatematika->id,
        ]);

        $tokenBahasa = Subscription::factory()->paid()->create([
            'user_id' => $guru->id,
            'exam_url_id' => $urlBahasa->id,
        ]);

        // Siswa 1 input token Matematika
        $this->postJson('/api/activation/verify', [
            'token' => $tokenMatematika->token,
            'student_name' => 'Siswa Kelas 10A',
        ])->assertOk()
            ->assertJsonPath('data.redirect_url', $urlMatematika->url)
            ->assertJsonPath('data.exam_name', 'Ujian Matematika');

        // Siswa 2 input token Bahasa
        $this->postJson('/api/activation/verify', [
            'token' => $tokenBahasa->token,
            'student_name' => 'Siswa Kelas 10B',
        ])->assertOk()
            ->assertJsonPath('data.redirect_url', $urlBahasa->url)
            ->assertJsonPath('data.exam_name', 'Ujian Bahasa');
    }
}
