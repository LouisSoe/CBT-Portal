<?php

namespace Tests\Feature;

use App\Models\ExamToken;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ExamTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSecurityTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_dapat_menghasilkan_violation_token_maksimal_6_karakter(): void
    {
        $user = User::factory()->create();
        $service = app(ExamTokenService::class);

        $token = $service->generateViolationToken($user);

        $this->assertNotNull($token->token);
        $this->assertLessThanOrEqual(6, strlen($token->token));
        $this->assertSame(6, strlen($token->token));
        $this->assertSame(ExamToken::TYPE_VIOLATION, $token->type);
        $this->assertTrue($token->is_active);
        $this->assertNull($token->used_at);
        $this->assertNotNull($token->expires_at);
        $this->assertSame(0, $token->usage_count);
    }

    public function test_guru_dapat_menghasilkan_exit_token_maksimal_6_karakter(): void
    {
        $user = User::factory()->create();
        $service = app(ExamTokenService::class);

        $token = $service->generateExitToken($user);

        $this->assertNotNull($token->token);
        $this->assertLessThanOrEqual(6, strlen($token->token));
        $this->assertSame(6, strlen($token->token));
        $this->assertSame(ExamToken::TYPE_EXIT, $token->type);
        $this->assertTrue($token->is_active);
        $this->assertNull($token->used_at);
    }

    public function test_violation_token_kedaluwarsa_setelah_5_menit_dan_tidak_otomatis_regenerate(): void
    {
        Carbon::setTestNow('2026-10-27 10:00:00');

        $user = User::factory()->create();
        $service = app(ExamTokenService::class);
        $token = $service->generateViolationToken($user);

        // Saat dibuat, langsung memiliki expires_at 5 menit kemudian
        $this->assertEquals(Carbon::parse('2026-10-27 10:05:00'), $token->expires_at);
        $this->assertSame(300, $token->remainingSeconds());

        // 3 menit setelah dibuat: masih valid dan bisa digunakan
        Carbon::setTestNow('2026-10-27 10:03:00');
        $this->assertFalse($token->fresh()->isExpired());
        $this->assertTrue($token->fresh()->isUsable());
        $this->assertSame(120, $token->fresh()->remainingSeconds());

        $result = $service->validateToken($token->token, ExamToken::TYPE_VIOLATION);
        $this->assertTrue($result['valid']);

        // 5 menit 1 detik setelah dibuat: token kedaluwarsa & tidak dapat dipakai lagi
        Carbon::setTestNow('2026-10-27 10:05:01');
        $this->assertTrue($token->fresh()->isExpired());
        $this->assertFalse($token->fresh()->isUsable());
        $this->assertSame(0, $token->fresh()->remainingSeconds());

        // Saat guru mengecek token aktif, sistem TIDAK meregenerasi token baru
        $activeToken = $service->getActiveViolationToken($user);
        $this->assertNotNull($activeToken);
        $this->assertSame($token->token, $activeToken->token);
        $this->assertTrue($activeToken->isExpired());
        $this->assertNull($activeToken->rotated_to_id);

        // Jumlah token di database tetap 1 (tidak bertambah otomatis)
        $this->assertSame(1, ExamToken::where('user_id', $user->id)->count());

        Carbon::setTestNow();
    }

    public function test_endpoint_api_validasi_berhasil_untuk_violation_token_dan_exit_token(): void
    {
        $user = User::factory()->create();
        $service = app(ExamTokenService::class);

        $violationToken = $service->generateViolationToken($user);
        $exitToken = $service->generateExitToken($user);

        // Validasi Violation Token
        $responseViolation = $this->postJson('/api/tokens/validate', [
            'token' => $violationToken->token,
            'type' => 'violation',
            'student_name' => 'Budi Santoso',
            'device_id' => 'DEV-12345',
        ]);

        $responseViolation->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token', $violationToken->token)
            ->assertJsonPath('data.type', 'violation')
            ->assertJsonPath('data.usage_count', 1);

        // Validasi Exit Token
        $responseExit = $this->postJson('/api/tokens/validate', [
            'token' => $exitToken->token,
            'type' => 'exit',
            'student_name' => 'Budi Santoso',
        ]);

        $responseExit->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token', $exitToken->token)
            ->assertJsonPath('data.type', 'exit')
            ->assertJsonPath('data.usage_count', 1);
    }

    public function test_endpoint_api_menolak_tipe_token_yang_tidak_sesuai(): void
    {
        $user = User::factory()->create();
        $service = app(ExamTokenService::class);
        $violationToken = $service->generateViolationToken($user);

        // Minta validasi sebagai exit token padahal tipenya violation
        $response = $this->postJson('/api/tokens/validate', [
            'token' => $violationToken->token,
            'type' => 'exit',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['token']]);
    }

    public function test_endpoint_api_menolak_token_yang_sudah_kedaluwarsa(): void
    {
        Carbon::setTestNow('2026-10-27 10:00:00');

        $user = User::factory()->create();
        $service = app(ExamTokenService::class);
        $token = $service->generateViolationToken($user);

        // Maju 6 menit (melebihi batas masa aktif 5 menit)
        Carbon::setTestNow('2026-10-27 10:06:00');

        $response = $this->postJson('/api/tokens/validate', [
            'token' => $token->token,
            'type' => 'violation',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Token pelanggaran sudah kedaluwarsa (melebihi batas 5 menit). Silakan minta token baru kepada guru.');

        Carbon::setTestNow();
    }

    public function test_endpoint_api_menolak_token_yang_tidak_aktif(): void
    {
        $token = ExamToken::factory()->violation()->create([
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/tokens/validate', [
            'token' => $token->token,
            'type' => 'violation',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_halaman_token_saya_mengarahkan_pengawasan_token_pelanggaran_dan_keluar_ke_monitoring(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/token');

        $response->assertOk()
            ->assertSee('Pengawasan Ujian')
            ->assertSee('Buka Monitoring Ujian')
            ->assertDontSee('Generate Token Pelanggaran')
            ->assertDontSee('Generate Exit Token');
    }

    public function test_guru_dapat_melakukan_aksi_generate_token_pelanggaran_dan_keluar_dari_halaman_token(): void
    {
        $user = User::factory()->create();

        // Generate Violation Token
        $responseViolation = $this->actingAs($user)->post('/token/pelanggaran/generate');
        $responseViolation->assertRedirect();
        $responseViolation->assertSessionHas('success');

        $this->assertDatabaseHas('exam_tokens', [
            'user_id' => $user->id,
            'type' => 'violation',
            'is_active' => true,
        ]);

        // Generate Exit Token
        $responseExit = $this->actingAs($user)->post('/token/keluar/generate');
        $responseExit->assertRedirect();
        $responseExit->assertSessionHas('success');

        $this->assertDatabaseHas('exam_tokens', [
            'user_id' => $user->id,
            'type' => 'exit',
            'is_active' => true,
        ]);
    }

    public function test_guru_dapat_mengelola_token_khusus_per_ujian_aktif_dan_beralih_antar_ujian(): void
    {
        $user = User::factory()->create();
        $examA = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Matematika 1']);
        $examB = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Fisika']);

        Subscription::factory()->paid()->create([
            'user_id' => $user->id,
            'exam_url_id' => $examA->id,
            'token' => 'TOKENKELASMATEMATIKA1234567890AB',
        ]);
        Subscription::factory()->paid()->create([
            'user_id' => $user->id,
            'exam_url_id' => $examB->id,
            'token' => 'TOKENKELASFISIKA1234567890ABCDEF',
        ]);

        // Akses halaman dengan memilih Ujian A
        $responseA = $this->actingAs($user)->get("/token?exam_url_id={$examA->id}");
        $responseA->assertOk()
            ->assertSee('TOKENKELASMATEMATIKA1234567890AB')
            ->assertSee('UTS Matematika 1')
            ->assertSee('2 Token Aktif');

        // Buat token pelanggaran untuk Ujian A
        $this->actingAs($user)->post('/token/pelanggaran/generate', [
            'exam_url_id' => $examA->id,
        ])->assertRedirect();

        // Buat token pelanggaran untuk Ujian B
        $this->actingAs($user)->post('/token/pelanggaran/generate', [
            'exam_url_id' => $examB->id,
        ])->assertRedirect();

        // Kedua token untuk kedua ujian tetap aktif secara independen
        $this->assertSame(1, ExamToken::where('user_id', $user->id)->where('exam_url_id', $examA->id)->where('is_active', true)->count());
        $this->assertSame(1, ExamToken::where('user_id', $user->id)->where('exam_url_id', $examB->id)->where('is_active', true)->count());
    }

    public function test_validasi_api_menolak_token_jika_exam_url_id_tidak_cocok(): void
    {
        $user = User::factory()->create();
        $examA = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Kimia']);
        $examB = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Biologi']);

        $service = app(ExamTokenService::class);
        $token = $service->generateViolationToken($user, $examA->id);

        // Validasi dengan exam_url_id yang salah
        $responseMismatch = $this->postJson('/api/tokens/validate', [
            'token' => $token->token,
            'type' => 'violation',
            'exam_url_id' => $examB->id,
        ]);

        $responseMismatch->assertStatus(422)
            ->assertJsonPath('success', false);

        // Validasi dengan exam_url_id yang benar
        $responseMatch = $this->postJson('/api/tokens/validate', [
            'token' => $token->token,
            'type' => 'violation',
            'exam_url_id' => $examA->id,
        ]);

        $responseMatch->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.exam_url_id', $examA->id)
            ->assertJsonPath('data.exam_name', 'UTS Kimia');
    }

    public function test_proctor_token_status_endpoint_returns_accurate_expiration_data(): void
    {
        $user = User::factory()->create();
        /** @var ExamTokenService $service */
        $service = app(ExamTokenService::class);
        $violationToken = $service->generateViolationToken($user);
        $exitToken = $service->generateExitToken($user);

        $response = $this->actingAs($user)->getJson(route('monitoring.proctor-status'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('violation.token', $violationToken->token)
            ->assertJsonPath('violation.is_active', true)
            ->assertJsonPath('violation.is_expired', false)
            ->assertJsonPath('exit.token', $exitToken->token)
            ->assertJsonStructure([
                'success',
                'violation' => [
                    'token',
                    'is_active',
                    'is_expired',
                    'expires_at_iso',
                    'expires_at_timestamp',
                    'remaining_seconds',
                ],
                'exit' => [
                    'token',
                    'is_active',
                ],
            ]);
    }

    public function test_halaman_token_saya_menampilkan_seluruh_token_kelas_aktif_jika_satu_ujian_memiliki_banyak_token(): void
    {
        $user = User::factory()->create();
        $exam = ExamUrl::factory()->create(['user_id' => $user->id, 'exam_name' => 'UTS Matematika']);

        // 2 token aktif untuk ujian yang sama (misal Kelas 1 dan Kelas 2)
        Subscription::factory()->paid()->create([
            'user_id' => $user->id,
            'exam_url_id' => $exam->id,
            'token' => 'TOKENKELAS1111111111111111111111',
        ]);
        Subscription::factory()->paid()->create([
            'user_id' => $user->id,
            'exam_url_id' => $exam->id,
            'token' => 'TOKENKELAS2222222222222222222222',
        ]);

        $response = $this->actingAs($user)->get("/token?exam_url_id={$exam->id}");

        $response->assertOk()
            ->assertSee('TOKEN KELAS AKTIF (2 KELAS)')
            ->assertSee('Token Kelas #1')
            ->assertSee('TOKENKELAS1111111111111111111111')
            ->assertSee('Salin Token Kelas #1')
            ->assertSee('Token Kelas #2')
            ->assertSee('TOKENKELAS2222222222222222222222')
            ->assertSee('Salin Token Kelas #2');
    }
}
