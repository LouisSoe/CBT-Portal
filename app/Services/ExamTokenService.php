<?php

namespace App\Services;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamToken;
use App\Models\ExamUrl;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan untuk mengelola Violations Token (Token Pelanggaran)
 * dan Exit Token (Token Keluar).
 *
 * Aturan bisnis:
 * 1. Panjang token maksimal 6 karakter (alphanumeric uppercase).
 * 2. Token Pelanggaran: saat pertama kali digunakan, dimulai interval 5 menit.
 *    Setelah interval 5 menit tersebut lewat, token otomatis kedaluwarsa / dirotasi
 *    agar token lama tidak dapat digunakan kembali.
 * 3. Token Keluar: digunakan untuk alur keluar dari mode ujian terkunci.
 * 4. Endpoint validasi memverifikasi keberadaan, kecocokan tipe, keaktifan,
 *    dan status kedaluwarsa token.
 */
class ExamTokenService
{
    /**
     * Karakter yang digunakan untuk membuat token 6 digit.
     * Menggunakan alfabet huruf besar dan angka tanpa karakter ambigu.
     */
    private const TOKEN_CHARACTERS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * Hasilkan kode token acak dengan panjang maksimal 6 karakter.
     */
    public function generateUniqueTokenCode(int $length = 6): string
    {
        $maxAttempts = 10;
        $charactersLength = strlen(self::TOKEN_CHARACTERS);

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::TOKEN_CHARACTERS[random_int(0, $charactersLength - 1)];
            }

            if (! ExamToken::where('token', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Gagal menghasilkan token unik 6 karakter.');
    }

    /**
     * Hasilkan token pelanggaran baru untuk guru.
     */
    public function generateViolationToken(User $user, ?int $examUrlId = null, ?string $notes = null): ExamToken
    {
        return DB::transaction(function () use ($user, $examUrlId, $notes) {
            // Nonaktifkan token pelanggaran aktif sebelumnya untuk cakupan ujian ini
            $deactivateQuery = ExamToken::query()
                ->where('user_id', $user->id)
                ->where('type', ExamToken::TYPE_VIOLATION)
                ->where('is_active', true);

            if ($examUrlId !== null) {
                $deactivateQuery->where('exam_url_id', $examUrlId);
            } else {
                $deactivateQuery->whereNull('exam_url_id');
            }

            $deactivateQuery->update(['is_active' => false]);

            $code = $this->generateUniqueTokenCode(6);

            $token = ExamToken::create([
                'user_id' => $user->id,
                'exam_url_id' => $examUrlId,
                'token' => $code,
                'type' => ExamToken::TYPE_VIOLATION,
                'is_active' => true,
                'used_at' => null,
                'expires_at' => now()->addMinutes(ExamToken::VIOLATION_DURATION_MINUTES),
                'usage_count' => 0,
                'notes' => $notes,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'generate_violation_token',
                'description' => "Menghasilkan token pelanggaran baru: {$code}".($examUrlId ? " (Ujian ID: {$examUrlId})" : '').'.',
                'subject_type' => ExamToken::class,
                'subject_id' => $token->id,
            ]);

            return $token;
        });
    }

    /**
     * Hasilkan token keluar baru untuk guru.
     */
    public function generateExitToken(User $user, ?int $examUrlId = null, ?string $notes = null): ExamToken
    {
        return DB::transaction(function () use ($user, $examUrlId, $notes) {
            // Nonaktifkan token keluar aktif sebelumnya untuk cakupan ujian ini
            $deactivateQuery = ExamToken::query()
                ->where('user_id', $user->id)
                ->where('type', ExamToken::TYPE_EXIT)
                ->where('is_active', true);

            if ($examUrlId !== null) {
                $deactivateQuery->where('exam_url_id', $examUrlId);
            } else {
                $deactivateQuery->whereNull('exam_url_id');
            }

            $deactivateQuery->update(['is_active' => false]);

            $code = $this->generateUniqueTokenCode(6);

            $token = ExamToken::create([
                'user_id' => $user->id,
                'exam_url_id' => $examUrlId,
                'token' => $code,
                'type' => ExamToken::TYPE_EXIT,
                'is_active' => true,
                'used_at' => null,
                'expires_at' => null,
                'usage_count' => 0,
                'notes' => $notes,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'generate_exit_token',
                'description' => "Menghasilkan token keluar baru: {$code}".($examUrlId ? " (Ujian ID: {$examUrlId})" : '').'.',
                'subject_type' => ExamToken::class,
                'subject_id' => $token->id,
            ]);

            return $token;
        });
    }

    /**
     * Rotasi token pelanggaran: menonaktifkan token lama dan membuat token baru 6 digit.
     */
    public function rotateViolationToken(ExamToken $oldToken): ExamToken
    {
        return DB::transaction(function () use ($oldToken) {
            $code = $this->generateUniqueTokenCode(6);

            $newToken = ExamToken::create([
                'user_id' => $oldToken->user_id,
                'exam_url_id' => $oldToken->exam_url_id,
                'token' => $code,
                'type' => ExamToken::TYPE_VIOLATION,
                'is_active' => true,
                'used_at' => null,
                'expires_at' => null,
                'usage_count' => 0,
                'notes' => 'Rotasi otomatis dari token '.$oldToken->token,
            ]);

            $oldToken->update([
                'is_active' => false,
                'rotated_to_id' => $newToken->id,
            ]);

            ActivityLog::create([
                'user_id' => $oldToken->user_id,
                'action_type' => 'rotate_violation_token',
                'description' => "Rotasi otomatis token pelanggaran {$oldToken->token} ke {$code}.",
                'subject_type' => ExamToken::class,
                'subject_id' => $newToken->id,
            ]);

            return $newToken;
        });
    }

    /**
     * Periksa token pelanggaran aktif milik guru (bisa difilter per examUrlId).
     * Tidak meregenerasi otomatis jika token telah kedaluwarsa.
     */
    public function getActiveViolationToken(User $user, ?int $examUrlId = null): ?ExamToken
    {
        $query = ExamToken::query()
            ->where('user_id', $user->id)
            ->where('type', ExamToken::TYPE_VIOLATION);

        if ($examUrlId !== null) {
            $query->where('exam_url_id', $examUrlId);
        }

        $token = $query->latest()->first();

        if (! $token) {
            return null;
        }

        if ($token->isExpired()) {
            if ($token->is_active) {
                $token->update(['is_active' => false]);
            }

            // Jika token sudah kedaluwarsa lebih dari 2 jam, tidak perlu ditampilkan lagi sebagai token aktif/terkini
            if ($token->expires_at && $token->expires_at->diffInHours(now()) >= 2) {
                return null;
            }
        }

        return $token;
    }

    /**
     * Dapatkan token keluar aktif milik guru (bisa difilter per examUrlId).
     */
    public function getActiveExitToken(User $user, ?int $examUrlId = null): ?ExamToken
    {
        $query = ExamToken::query()
            ->where('user_id', $user->id)
            ->where('type', ExamToken::TYPE_EXIT)
            ->where('is_active', true);

        if ($examUrlId !== null) {
            $query->where('exam_url_id', $examUrlId);
        }

        return $query->latest()->first();
    }

    /**
     * Dapatkan daftar riwayat token guru.
     */
    public function getRecentTokens(User $user, int $limit = 10, ?int $examUrlId = null)
    {
        $query = ExamToken::query()
            ->where('user_id', $user->id)
            ->with(['examUrl', 'rotatedTo']);

        if ($examUrlId !== null) {
            $query->where('exam_url_id', $examUrlId);
        }

        return $query->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Validasi token (pelanggaran atau keluar).
     *
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validateToken(string $tokenCode, string $expectedType, array $metadata = []): array
    {
        $tokenCode = strtoupper(trim($tokenCode));
        $expectedType = strtolower(trim($expectedType));

        $token = ExamToken::query()
            ->where('token', $tokenCode)
            ->with(['user', 'examUrl'])
            ->first();

        if (! $token) {
            throw ValidationException::withMessages([
                'token' => 'Token tidak valid atau tidak ditemukan.',
            ]);
        }

        if (! empty($metadata['exam_url_id']) && $token->exam_url_id !== null) {
            if ((int) $token->exam_url_id !== (int) $metadata['exam_url_id']) {
                throw ValidationException::withMessages([
                    'token' => 'Token ini tidak terdaftar untuk ujian ini.',
                ]);
            }
        }

        if ($token->type !== $expectedType) {
            $typeName = $expectedType === ExamToken::TYPE_VIOLATION ? 'Pelanggaran' : 'Keluar';
            throw ValidationException::withMessages([
                'token' => "Tipe token tidak sesuai. Token ini bukan token {$typeName}.",
            ]);
        }

        // Cek apakah token sudah tidak aktif
        if (! $token->is_active) {
            throw ValidationException::withMessages([
                'token' => 'Token sudah tidak aktif atau telah dirotasi.',
            ]);
        }

        // Cek apakah token sudah kedaluwarsa
        if ($token->isExpired()) {
            if ($token->is_active) {
                $token->update(['is_active' => false]);
            }

            throw ValidationException::withMessages([
                'token' => 'Token pelanggaran sudah kedaluwarsa (melebihi batas 5 menit). Silakan minta token baru kepada guru.',
            ]);
        }

        // Token valid! Update status penggunaan dan proses pelanggaran/keluar
        $result = DB::transaction(function () use ($token, $metadata) {
            $studentName = $metadata['student_name'] ?? 'Siswa';
            $deviceId = $metadata['device_id'] ?? null;
            $examUrlId = $metadata['exam_url_id'] ?? $token->exam_url_id;

            // Cari sesi siswa terkait
            $session = null;
            if ($studentName || $deviceId) {
                $sessionQuery = ActivationSession::query();
                if ($examUrlId) {
                    $sessionQuery->where('exam_url_id', $examUrlId);
                }
                $sessionQuery->where(function ($q) use ($studentName, $deviceId) {
                    if ($studentName) {
                        $q->whereRaw('LOWER(student_name) = ?', [strtolower(trim($studentName))]);
                    }
                    if ($deviceId) {
                        $q->orWhere('device_id', $deviceId);
                    }
                });
                $session = $sessionQuery->latest('activated_at')->first();
            }

            $newViolationCount = 0;

            // Jika token bertipe pelanggaran (violation)
            if ($token->type === ExamToken::TYPE_VIOLATION) {
                // Ambil batas toleransi dari ExamUrl
                $examUrl = $session?->examUrl ?? ($token->examUrl ?? ($examUrlId ? ExamUrl::find($examUrlId) : null));
                $maxViolations = $examUrl?->max_violations;

                $newViolationCount = ($session?->violation_count ?? 0) + 1;

                if ($session) {
                    $updateData = [
                        'violation_count' => $newViolationCount,
                        'device_id' => $session->device_id ?: $deviceId,
                    ];

                    // Jika telah mencapai/melebihi batas toleransi, tandai sesi siswa sebagai diblokir.
                    // Catatan: Token pelanggaran tetap valid untuk membuka layar saat ini;
                    // Pemblokiran akan aktif saat siswa ingin masuk ujian lagi via aktivasi.
                    if ($examUrl && $maxViolations !== null && $newViolationCount >= $maxViolations) {
                        $wasAlreadyBlocked = $session->is_blocked;
                        $updateData['is_blocked'] = true;
                        $updateData['status'] = 'diblokir';
                        $updateData['blocked_at'] = $session->blocked_at ?: now();
                        $updateData['block_reason'] = "Pelanggaran ke-{$newViolationCount} telah mencapai batas maksimal ({$maxViolations} kali). Akses masuk ujian berikutnya diblokir.";

                        if (! $wasAlreadyBlocked) {
                            ActivityLog::create([
                                'user_id' => $token->user_id,
                                'action_type' => 'student_blocked',
                                'description' => "Siswa \"{$studentName}\" mencapai batas pelanggaran ({$newViolationCount}/{$maxViolations} kali). Siswa akan diblokir saat mencoba masuk ujian lagi.",
                                'subject_type' => ActivationSession::class,
                                'subject_id' => $session->id,
                            ]);
                        }
                    }

                    $session->update($updateData);
                }
            } elseif ($token->type === ExamToken::TYPE_EXIT) {
                // Jika token bertipe keluar, tandai sesi siswa selesai jika ditemukan
                if ($session && $session->status === 'masuk') {
                    $session->update([
                        'status' => 'selesai',
                        'completed_at' => now(),
                    ]);
                }
            }

            if ($token->used_at === null) {
                $token->used_at = now();
            }

            $token->increment('usage_count');
            $token->save();

            ActivityLog::create([
                'user_id' => $token->user_id,
                'action_type' => "validate_{$token->type}_token",
                'description' => "Token {$token->type} ({$token->token}) berhasil divalidasi oleh {$studentName}".($deviceId ? " [Device: {$deviceId}]" : '').'.',
                'subject_type' => ExamToken::class,
                'subject_id' => $token->id,
            ]);

            return [
                'valid' => true,
                'message' => 'Token berhasil divalidasi.',
                'token' => $token->token,
                'type' => $token->type,
                'is_active' => $token->is_active,
                'used_at' => $token->used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'remaining_seconds' => $token->remainingSeconds(),
                'usage_count' => $token->usage_count,
                'exam_url_id' => $token->exam_url_id,
                'exam_name' => $token->examUrl?->exam_name,
                'violation_count' => $session?->violation_count ?? $newViolationCount,
            ];
        });

        return $result;
    }
}
