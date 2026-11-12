<?php

namespace App\Http\Controllers;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Services\ExamTokenService;
use App\Services\MonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly MonitoringService $monitoringService,
        private readonly ExamTokenService $examTokenService,
    ) {}

    /**
     * Halaman monitoring sesi siswa.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Selaraskan status sesi dengan token yang sudah kedaluwarsa.
        $this->monitoringService->markExpiredSessions($user);

        $selectedExamUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;

        $filter = [
            'status' => $request->input('status'),
            'exam_url_id' => $selectedExamUrlId,
        ];

        $activeViolationToken = $this->examTokenService->getActiveViolationToken($user, $selectedExamUrlId);
        $activeExitToken = $this->examTokenService->getActiveExitToken($user, $selectedExamUrlId);

        $activeSubscription = Subscription::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('assigned_to_user_id', $user->id);
            })
            ->when($selectedExamUrlId, fn ($q) => $q->where('exam_url_id', $selectedExamUrlId))
            ->where(function ($q) {
                $q->where('status', 'paid')
                    ->orWhere(fn ($sub) => $sub->where('status', 'expired')->where('token_expired_at', '>', now()->subMinutes(120)));
            })
            ->latest('id')
            ->first();

        return view('monitoring.index', [
            'summary' => $this->monitoringService->summaryFor($user),
            'sessions' => $this->monitoringService->sessionsFor($user, $filter),
            'examUrls' => ExamUrl::query()->where('user_id', $user->id)->orderBy('exam_name')->get(),
            'filter' => $filter,
            'selectedExamUrlId' => $selectedExamUrlId,
            'activeViolationToken' => $activeViolationToken,
            'activeExitToken' => $activeExitToken,
            'activeSubscription' => $activeSubscription,
        ]);
    }

    /**
     * Feed JSON untuk polling live sesi.
     */
    public function feed(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->monitoringService->feedFor($request->user()),
        ]);
    }

    /**
     * Buka blokir siswa dari menu monitoring.
     */
    public function unblock(Request $request, ActivationSession $session): RedirectResponse
    {
        $user = $request->user();
        $reason = $request->input('reason');

        $this->monitoringService->unblockSession($user, $session, $reason);

        return redirect()
            ->route('monitoring.index')
            ->with('success', "Blokir siswa \"{$session->student_name}\" berhasil dibuka. Siswa dapat melanjutkan ujian menggunakan Token Pelanggaran.");
    }

    /**
     * Buat atau rotasi token pelanggaran (maksimal 6 karakter).
     */
    public function generateViolationToken(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;

        $token = $this->examTokenService->generateViolationToken($user, $examUrlId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Token pelanggaran baru berhasil dibuat: {$token->token}",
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
     * Buat token keluar ujian (maksimal 6 karakter).
     */
    public function generateExitToken(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;

        $token = $this->examTokenService->generateExitToken($user, $examUrlId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Token keluar baru berhasil dibuat: {$token->token}",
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
     * Status token pengawas untuk update live AJAX di halaman monitoring.
     */
    public function proctorTokenStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $examUrlId = $request->filled('exam_url_id') ? (int) $request->input('exam_url_id') : null;
        $violation = $this->examTokenService->getActiveViolationToken($user, $examUrlId);
        $exit = $this->examTokenService->getActiveExitToken($user, $examUrlId);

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

    /**
     * Akhiri satu sesi siswa.
     */
    public function endSession(Request $request, ActivationSession $session): RedirectResponse
    {
        $this->monitoringService->endSession($request->user(), $session);

        return redirect()
            ->route('monitoring.index')
            ->with('success', "Sesi \"{$session->student_name}\" telah diakhiri.");
    }

    /**
     * Akhiri semua sesi yang masih berjalan.
     */
    public function endAll(Request $request): RedirectResponse
    {
        $jumlah = $this->monitoringService->endAllSessions($request->user());

        if ($jumlah === 0) {
            return redirect()
                ->route('monitoring.index')
                ->with('info', 'Tidak ada sesi yang sedang berjalan.');
        }

        return redirect()
            ->route('monitoring.index')
            ->with('success', "{$jumlah} sesi siswa telah diakhiri.");
    }
}
