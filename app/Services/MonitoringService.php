<?php

namespace App\Services;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Monitoring sesi siswa untuk guru.
 *
 * PENTING - batas kemampuan yang disengaja:
 * URL ujian dapat menunjuk ke aplikasi pihak ketiga (Google Form, Kahoot,
 * Quizizz) yang tidak dapat memanggil API portal. Karena itu tidak ada
 * heartbeat, dan status tidak boleh mengklaim "aktif/idle/terputus".
 * Status yang jujur hanya: masuk, selesai, kedaluwarsa.
 */
class MonitoringService
{
    /**
     * Ringkasan angka untuk kartu statistik.
     *
     * @return array{total: int, masuk: int, selesai: int, kedaluwarsa: int, diblokir: int, hari_ini: int}
     */
    public function summaryFor(User $user): array
    {
        $base = $this->baseQuery($user);

        $perStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return [
            'total' => (int) $perStatus->sum(),
            'masuk' => (int) ($perStatus['masuk'] ?? 0),
            'selesai' => (int) ($perStatus['selesai'] ?? 0),
            'kedaluwarsa' => (int) ($perStatus['kedaluwarsa'] ?? 0),
            'diblokir' => (int) (clone $base)->where(fn ($q) => $q->where('status', 'diblokir')->orWhere('is_blocked', true))->count(),
            'hari_ini' => (int) (clone $base)->whereDate('activated_at', now()->toDateString())->count(),
        ];
    }

    /**
     * Daftar sesi siswa, terbaru lebih dulu.
     *
     * @param  array{status?: string|null, exam_url_id?: int|null}  $filter
     */
    public function sessionsFor(User $user, array $filter = [], int $limit = 100): Collection
    {
        return $this->baseQuery($user)
            ->with(['examUrl', 'subscription.planOption'])
            ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filter['exam_url_id'] ?? null, fn ($q, $id) => $q->where('exam_url_id', $id))
            ->orderByDesc('activated_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Data feed untuk polling (JSON ringan).
     *
     * @return array<string, mixed>
     */
    public function feedFor(User $user): array
    {
        $sessions = $this->sessionsFor($user, [], 100);

        return [
            'summary' => $this->summaryFor($user),
            'sessions' => $sessions->map(fn (ActivationSession $s) => [
                'id' => $s->id,
                'student_name' => $s->student_name,
                'exam_name' => $s->examUrl?->exam_name ?? '-',
                'status' => $s->status,
                'is_blocked' => $s->isBlocked(),
                'violation_count' => $s->violation_count,
                'max_violations' => $s->examUrl?->max_violations,
                'status_badge' => $s->statusBadge(),
                'activated_at' => $s->activated_at?->format('H:i:s'),
                'completed_at' => $s->completed_at?->format('H:i:s'),
                'duration' => $this->formatDuration($s->durationInSeconds()),
                'plan_name' => $s->subscription?->planOption?->name,
            ])->values(),
        ];
    }

    /**
     * Buka blokir siswa oleh guru/pengawas dari menu monitoring.
     */
    public function unblockSession(User $user, ActivationSession $session, ?string $reason = null): void
    {
        $this->assertOwned($user, $session);

        if (! $session->isBlocked()) {
            return;
        }

        DB::transaction(function () use ($user, $session, $reason) {
            $maxViolations = $session->examUrl?->max_violations ?? 2;

            $session->update([
                'is_blocked' => false,
                'status' => 'masuk',
                'unblocked_at' => now(),
                'unblock_reason' => $reason ?: 'Dibuka oleh guru dari menu monitoring',
                // Berikan 1 kesempatan lagi: set violation_count ke max_violations - 1
                'violation_count' => max(0, $maxViolations - 1),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'unblock_student',
                'description' => "Guru membuka blokir siswa \"{$session->student_name}\" dari menu monitoring.",
                'subject_type' => ActivationSession::class,
                'subject_id' => $session->id,
            ]);
        });
    }

    /**
     * Akhiri satu sesi siswa.
     */
    public function endSession(User $user, ActivationSession $session): void
    {
        $this->assertOwned($user, $session);

        if ($session->status !== 'masuk') {
            return;
        }

        DB::transaction(function () use ($user, $session) {
            $session->update([
                'status' => 'selesai',
                'completed_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'end_session',
                'description' => "Mengakhiri sesi \"{$session->student_name}\".",
                'subject_type' => ActivationSession::class,
                'subject_id' => $session->id,
            ]);
        });
    }

    /**
     * Akhiri semua sesi yang masih berstatus "masuk".
     *
     * @return int jumlah sesi yang diakhiri
     */
    public function endAllSessions(User $user): int
    {
        $sessions = $this->baseQuery($user)->where('status', 'masuk')->get();

        if ($sessions->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($user, $sessions) {
            ActivationSession::whereIn('id', $sessions->pluck('id'))->update([
                'status' => 'selesai',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'end_all_sessions',
                'description' => 'Mengakhiri '.$sessions->count().' sesi siswa sekaligus.',
            ]);
        });

        return $sessions->count();
    }

    /**
     * Tandai sesi milik langganan yang tokennya sudah kedaluwarsa.
     *
     * Dipanggil saat membuka halaman monitoring agar angka tetap jujur.
     */
    public function markExpiredSessions(User $user): int
    {
        $ids = $this->baseQuery($user)
            ->where('status', 'masuk')
            ->whereHas('subscription', function ($q) {
                $q->where('token_expired_at', '<', now());
            })
            ->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return ActivationSession::whereIn('id', $ids)->update([
            'status' => 'kedaluwarsa',
            'updated_at' => now(),
        ]);
    }

    private function baseQuery(User $user)
    {
        return ActivationSession::query()
            ->whereHas('subscription', fn ($q) => $q->where('user_id', $user->id));
    }

    private function assertOwned(User $user, ActivationSession $session): void
    {
        $ownerId = $session->subscription?->user_id;

        abort_unless($ownerId === $user->id, 403, 'Anda tidak berhak mengakses sesi ini.');
    }

    private function formatDuration(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        $menit = intdiv($seconds, 60);
        $sisa = $seconds % 60;

        return sprintf('%d mnt %02d dtk', $menit, $sisa);
    }
}
