<?php

namespace App\Services;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\TeacherSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi token oleh aplikasi siswa (Flutter).
 *
 * Aturan yang disepakati:
 * - Token tidak diikat ke perangkat (tanpa device_id).
 * - Tanpa kuota: bebas dipakai selama belum kedaluwarsa.
 * - Setiap verifikasi SELALU membuat baris sesi baru.
 * - URL tujuan diambil dari URL aktif guru pemilik token SAAT verifikasi
 *   dan disimpan sebagai snapshot. Mengganti URL di tengah ujian tidak
 *   memindahkan siswa yang sedang ujian; mereka harus memasukkan token ulang.
 */
class ActivationService
{
    /**
     * Verifikasi token dan tentukan URL ujian tujuan.
     *
     * @return array<string, mixed>
     */
    public function verify(string $token, string $studentName, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $token = trim($token);

        $subscription = Subscription::query()
            ->where('token', $token)
            ->with('planOption')
            ->first();

        if (! $subscription) {
            throw ValidationException::withMessages([
                'token' => 'Token tidak valid.',
            ]);
        }

        if ($subscription->status !== 'paid') {
            throw ValidationException::withMessages([
                'token' => 'Token belum aktif. Pastikan pembayaran sudah diterima.',
            ]);
        }

        if ($subscription->token_expired_at === null || $subscription->token_expired_at->isPast()) {
            if ($subscription->status === 'paid') {
                $subscription->update(['status' => 'expired']);
            }

            throw ValidationException::withMessages([
                'token' => 'Token sudah kedaluwarsa. Hubungi guru Anda.',
            ]);
        }

        $examUrl = $this->resolveActiveExamUrl($subscription);

        if (! $examUrl) {
            throw ValidationException::withMessages([
                'token' => 'Guru belum mengatur URL ujian. Silakan hubungi guru Anda.',
            ]);
        }

        return DB::transaction(function () use ($subscription, $examUrl, $studentName, $ipAddress, $userAgent, $token) {
            // Selalu sesi baru: siswa yang sama boleh masuk berkali-kali.
            $session = ActivationSession::create([
                'subscription_id' => $subscription->id,
                'exam_url_id' => $examUrl->id,
                'student_name' => $studentName,
                'token_used' => $token,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'activated_at' => now(),
                'status' => 'masuk',
            ]);

            ActivityLog::create([
                'user_id' => $subscription->user_id,
                'action_type' => 'student_activated',
                'description' => "Siswa \"{$studentName}\" masuk ujian \"{$examUrl->exam_name}\".",
                'subject_type' => ActivationSession::class,
                'subject_id' => $session->id,
            ]);

            return [
                'valid' => true,
                'message' => 'Token valid. Selamat mengerjakan.',
                'session_id' => $session->id,
                'student_name' => $studentName,
                'exam_name' => $examUrl->exam_name,
                'redirect_url' => $examUrl->url,
                'expires_at' => $subscription->token_expired_at->toIso8601String(),
                'remaining_seconds' => max(0, now()->diffInSeconds($subscription->token_expired_at, false)),
            ];
        });
    }

    /**
     * Tandai sesi siswa selesai (dipanggil Flutter saat siswa menekan "Selesai").
     */
    public function complete(int $sessionId): ActivationSession
    {
        $session = ActivationSession::query()->findOrFail($sessionId);

        if ($session->status === 'selesai') {
            return $session;
        }

        DB::transaction(function () use ($session) {
            $session->update([
                'status' => 'selesai',
                'completed_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $session->subscription->user_id,
                'action_type' => 'student_completed',
                'description' => "Siswa \"{$session->student_name}\" menyelesaikan ujian.",
                'subject_type' => ActivationSession::class,
                'subject_id' => $session->id,
            ]);
        });

        return $session->refresh();
    }

    /**
     * URL ujian aktif milik guru pemilik token.
     */
    private function resolveActiveExamUrl(Subscription $subscription): ?ExamUrl
    {
        $examUrl = TeacherSetting::query()
            ->where('user_id', $subscription->user_id)
            ->with('activeExamUrl')
            ->first()
            ?->activeExamUrl;

        // URL harus masih boleh dipakai.
        if ($examUrl && ! $examUrl->is_active) {
            return null;
        }

        return $examUrl;
    }
}
