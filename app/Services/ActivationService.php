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
    public function verify(string $token, string $studentName, ?string $ipAddress = null, ?string $userAgent = null, ?string $deviceId = null): array
    {
        $token = trim($token);

        $subscription = Subscription::query()
            ->where('token', $token)
            ->with(['planOption', 'examUrl'])
            ->first();

        if ($subscription) {
            return $this->verifySubscriptionToken($subscription, $token, $studentName, $ipAddress, $userAgent, $deviceId);
        }

        throw ValidationException::withMessages([
            'token' => 'Token tidak valid.',
        ]);
    }

    private function verifySubscriptionToken(
        Subscription $subscription,
        string $token,
        string $studentName,
        ?string $ipAddress,
        ?string $userAgent,
        ?string $deviceId = null
    ): array {
        if ($subscription->status !== 'paid') {
            throw ValidationException::withMessages([
                'token' => 'Token belum aktif. Pastikan pembayaran sudah diterima.',
            ]);
        }

        if ($subscription->scheduled_start_at && now()->lt($subscription->scheduled_start_at)) {
            throw ValidationException::withMessages([
                'token' => 'Ujian belum dimulai. Jadwal ujian: '.$subscription->scheduled_start_at->translatedFormat('d M Y, H:i').' WIB.',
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

        $maxViolations = $examUrl->max_violations;
        $hasViolationLimit = $maxViolations !== null;

        // Cek apakah siswa atau perangkat ini sedang diblokir atau telah mencapai batas pelanggaran untuk ujian ini
        $previousSession = ActivationSession::query()
            ->where('exam_url_id', $examUrl->id)
            ->where(function ($q) use ($studentName, $deviceId) {
                $q->whereRaw('LOWER(student_name) = ?', [strtolower(trim($studentName))]);
                if (! empty($deviceId)) {
                    $q->orWhere('device_id', $deviceId);
                }
            })
            ->latest('activated_at')
            ->first();

        $isBlocked = false;
        if ($previousSession) {
            if ($previousSession->isBlocked()) {
                $isBlocked = true;
            } elseif ($hasViolationLimit && $previousSession->violation_count >= $maxViolations) {
                $isBlocked = true;
                $previousSession->update([
                    'is_blocked' => true,
                    'status' => 'diblokir',
                    'blocked_at' => $previousSession->blocked_at ?: now(),
                    'block_reason' => $previousSession->block_reason ?: "Pelanggaran mencapai batas maksimal ({$maxViolations} kali).",
                ]);
            }
        }

        if ($isBlocked) {
            throw ValidationException::withMessages([
                'token' => "Nama siswa atau perangkat ini telah diblokir permanen dari ujian \"{$examUrl->exam_name}\" karena melebihi batas toleransi pelanggaran. Silakan hubungi guru pengawas.",
            ]);
        }

        return DB::transaction(function () use ($subscription, $examUrl, $studentName, $ipAddress, $userAgent, $deviceId, $token, $maxViolations, $hasViolationLimit) {
            // Ambil hitungan pelanggaran sebelumnya jika ada
            $previousViolationCount = ActivationSession::query()
                ->where('exam_url_id', $examUrl->id)
                ->whereRaw('LOWER(student_name) = ?', [strtolower(trim($studentName))])
                ->max('violation_count') ?? 0;

            // Selalu sesi baru: siswa yang sama boleh masuk berkali-kali jika belum diblokir.
            $session = ActivationSession::create([
                'subscription_id' => $subscription->id,
                'exam_url_id' => $examUrl->id,
                'student_name' => $studentName,
                'device_id' => $deviceId,
                'token_used' => $token,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'activated_at' => now(),
                'status' => 'masuk',
                'violation_count' => $previousViolationCount,
                'is_blocked' => false,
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
                'max_violations' => $maxViolations,
                'has_violation_limit' => $hasViolationLimit,
                'violation_count' => $previousViolationCount,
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

            if ($session->subscription_id && $session->subscription) {
                ActivityLog::create([
                    'user_id' => $session->subscription->user_id,
                    'action_type' => 'student_completed',
                    'description' => "Siswa \"{$session->student_name}\" menyelesaikan ujian.",
                    'subject_type' => ActivationSession::class,
                    'subject_id' => $session->id,
                ]);
            }
        });

        return $session->refresh();
    }

    /**
     * URL ujian aktif milik token atau guru pemilik token.
     *
     * Bila token dibeli school admin dan diassign ke guru (assigned_to_user_id != null),
     * URL ujian diambil dari setting guru penerima, bukan school admin.
     */
    private function resolveActiveExamUrl(Subscription $subscription): ?ExamUrl
    {
        // 1. Cek apakah token sudah dipasangkan langsung ke 1 URL ujian tertentu.
        if ($subscription->examUrl) {
            return $subscription->examUrl->is_active ? $subscription->examUrl : null;
        }

        // 2. Resolusi pemilik efektif: guru penerima jika diassign, atau pembeli.
        $effectiveUserId = $subscription->assigned_to_user_id ?? $subscription->user_id;

        // 3. Fallback: URL aktif umum milik pemilik efektif token.
        $examUrl = TeacherSetting::query()
            ->where('user_id', $effectiveUserId)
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
