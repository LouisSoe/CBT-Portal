<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\User;
use App\Services\ExamTokenService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly ExamTokenService $examTokenService,
    ) {}

    public function index(Request $request): View
    {
        $admin = $request->user();
        $schoolId = (int) $admin->school_id;

        $filters = [
            'status' => $request->input('status'),
            'teacher_id' => $request->filled('teacher_id') ? (int) $request->input('teacher_id') : null,
            'exam_url_id' => $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null,
            'search' => $request->input('search'),
        ];

        $base = ActivationSession::query()
            ->where(function (Builder $query) use ($schoolId) {
                $query->whereHas('subscription.user', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('subscription.assignedTo', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('examUrl', fn (Builder $q) => $q->where('school_id', $schoolId));
            });

        // Ringkasan status
        $perStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $summary = [
            'total' => (int) $perStatus->sum(),
            'masuk' => (int) ($perStatus['masuk'] ?? 0),
            'selesai' => (int) ($perStatus['selesai'] ?? 0),
            'kedaluwarsa' => (int) ($perStatus['kedaluwarsa'] ?? 0),
            'diblokir' => (int) (clone $base)->where(fn ($q) => $q->where('status', 'diblokir')->orWhere('is_blocked', true))->count(),
            'hari_ini' => (int) (clone $base)->whereDate('activated_at', today())->count(),
        ];

        // Query daftar sesi terfilter
        $query = (clone $base)
            ->with(['examUrl', 'subscription.user'])
            ->latest('activated_at');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['teacher_id'])) {
            $query->whereHas('subscription', fn ($q) => $q->where('user_id', $filters['teacher_id']));
        }

        if (! empty($filters['exam_url_id'])) {
            $query->where('exam_url_id', $filters['exam_url_id']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where('student_name', 'like', "%{$search}%");
        }

        $sessions = $query->paginate(25)->withQueryString();

        $teachers = User::query()
            ->where('school_id', $schoolId)
            ->where('is_school_admin', false)
            ->orderBy('full_name')
            ->get();

        $examUrls = ExamUrl::query()
            ->where('school_id', $schoolId)
            ->orderBy('exam_name')
            ->get();

        $activeViolationToken = $this->examTokenService->getActiveViolationToken($admin, $filters['exam_url_id']);
        $activeExitToken = $this->examTokenService->getActiveExitToken($admin, $filters['exam_url_id']);

        return view('school.monitoring.index', [
            'school' => $admin->school,
            'summary' => $summary,
            'sessions' => $sessions,
            'teachers' => $teachers,
            'examUrls' => $examUrls,
            'filters' => $filters,
            'activeViolationToken' => $activeViolationToken,
            'activeExitToken' => $activeExitToken,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $admin = $request->user();
        $schoolId = (int) $admin->school_id;

        $sessions = ActivationSession::query()
            ->where(function (Builder $query) use ($schoolId) {
                $query->whereHas('subscription.user', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('subscription.assignedTo', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('examUrl', fn (Builder $q) => $q->where('school_id', $schoolId));
            })
            ->with(['examUrl', 'subscription.user', 'subscription.assignedTo'])
            ->latest('activated_at')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions->map(fn (ActivationSession $s) => [
                'id' => $s->id,
                'student_name' => $s->student_name,
                'teacher_name' => $s->subscription?->assignedTo?->full_name ?? $s->subscription?->user?->full_name ?? '-',
                'exam_name' => $s->examUrl?->exam_name ?? '-',
                'status' => $s->status,
                'activated_at' => $s->activated_at?->format('H:i:s'),
                'completed_at' => $s->completed_at?->format('H:i:s'),
            ]),
        ]);
    }

    public function endSession(Request $request, ActivationSession $session): RedirectResponse
    {
        $admin = $request->user();
        $this->assertBelongsToSchool($admin, $session);

        $session->update([
            'status' => 'selesai',
            'completed_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'action_type' => 'school_admin_end_session',
            'description' => "Admin Sekolah \"{$admin->full_name}\" mengakhiri sesi siswa \"{$session->student_name}\".",
            'subject_type' => ActivationSession::class,
            'subject_id' => $session->id,
        ]);

        return back()->with('success', "Sesi pengerjaan siswa \"{$session->student_name}\" berhasil diakhiri.");
    }

    /**
     * Buka blokir siswa dari menu monitoring sekolah.
     */
    public function unblock(Request $request, ActivationSession $session): RedirectResponse
    {
        $admin = $request->user();
        $this->assertBelongsToSchool($admin, $session);

        if (! $session->isBlocked()) {
            return back()->with('info', 'Siswa ini tidak dalam status diblokir.');
        }

        $reason = $request->input('reason') ?: 'Dibuka oleh admin sekolah dari menu monitoring';
        $maxViolations = $session->examUrl?->max_violations ?? 2;

        DB::transaction(function () use ($admin, $session, $reason, $maxViolations) {
            $session->update([
                'is_blocked' => false,
                'status' => 'masuk',
                'unblocked_at' => now(),
                'unblock_reason' => $reason,
                'violation_count' => max(0, $maxViolations - 1),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => 'school_admin_unblock_student',
                'description' => "Admin Sekolah \"{$admin->full_name}\" membuka blokir siswa \"{$session->student_name}\".",
                'subject_type' => ActivationSession::class,
                'subject_id' => $session->id,
            ]);
        });

        return back()->with('success', "Blokir siswa \"{$session->student_name}\" berhasil dibuka. Siswa dapat melanjutkan ujian menggunakan Token Pelanggaran.");
    }

    /**
     * Buat atau rotasi token pelanggaran sekolah.
     */
    public function generateViolationToken(Request $request): RedirectResponse|JsonResponse
    {
        $admin = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;

        $token = $this->examTokenService->generateViolationToken($admin, $examUrlId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Token pelanggaran sekolah baru berhasil dibuat: {$token->token}",
                'data' => [
                    'token' => $token->token,
                    'type' => $token->type,
                    'created_at' => $token->created_at?->translatedFormat('d M Y, H:i'),
                ],
            ]);
        }

        return back()->with('success', "Token Pelanggaran baru ({$token->token}) berhasil dibuat! Token berlaku selama 5 menit.");
    }

    /**
     * Buat token keluar sekolah.
     */
    public function generateExitToken(Request $request): RedirectResponse|JsonResponse
    {
        $admin = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;

        $token = $this->examTokenService->generateExitToken($admin, $examUrlId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Token keluar sekolah baru berhasil dibuat: {$token->token}",
                'data' => [
                    'token' => $token->token,
                    'type' => $token->type,
                    'created_at' => $token->created_at?->translatedFormat('d M Y, H:i'),
                ],
            ]);
        }

        return back()->with('success', "Token Keluar baru ({$token->token}) berhasil dibuat! Digunakan untuk mengizinkan siswa keluar dari ujian.");
    }

    /**
     * Status token pengawas untuk update live AJAX di monitoring sekolah.
     */
    public function proctorTokenStatus(Request $request): JsonResponse
    {
        $admin = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;
        $violation = $this->examTokenService->getActiveViolationToken($admin, $examUrlId);
        $exit = $this->examTokenService->getActiveExitToken($admin, $examUrlId);

        return response()->json([
            'success' => true,
            'violation' => $violation ? [
                'token' => $violation->token,
                'is_active' => $violation->isUsable(),
                'is_expired' => $violation->isExpired(),
                'used_at' => $violation->used_at?->translatedFormat('d M Y, H:i:s'),
                'expires_at' => $violation->expires_at?->translatedFormat('d M Y, H:i:s'),
                'expires_at_iso' => $violation->expires_at?->toIso8601String(),
                'expires_at_timestamp' => $violation->expires_at ? $violation->expires_at->timestamp * 1000 : null,
                'remaining_seconds' => $violation->remainingSeconds(),
                'usage_count' => $violation->usage_count,
            ] : null,
            'exit' => $exit ? [
                'token' => $exit->token,
                'is_active' => $exit->is_active,
                'usage_count' => $exit->usage_count,
            ] : null,
        ]);
    }

    public function endAll(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $schoolId = (int) $admin->school_id;

        $count = ActivationSession::query()
            ->where(function (Builder $query) use ($schoolId) {
                $query->whereHas('subscription.user', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('subscription.assignedTo', fn (Builder $q) => $q->where('school_id', $schoolId))
                    ->orWhereHas('examUrl', fn (Builder $q) => $q->where('school_id', $schoolId));
            })
            ->where('status', 'masuk')
            ->update([
                'status' => 'selesai',
                'completed_at' => now(),
            ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'action_type' => 'school_admin_end_all_sessions',
            'description' => "Admin Sekolah \"{$admin->full_name}\" mengakhiri seluruh sesi ({$count} siswa) yang sedang aktif.",
            'subject_type' => User::class,
            'subject_id' => $admin->id,
        ]);

        return back()->with('success', "Sebanyak {$count} sesi ujian siswa berhasil diakhiri serentak.");
    }

    private function assertBelongsToSchool(User $admin, ActivationSession $session): void
    {
        $ownerSchoolId = $session->subscription?->user?->school_id
            ?? $session->subscription?->assignedTo?->school_id
            ?? $session->examUrl?->school_id;

        if ($ownerSchoolId !== $admin->school_id) {
            abort(403, 'Sesi ini bukan milik sekolah Anda.');
        }
    }
}
