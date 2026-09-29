<?php

namespace App\Http\Controllers;

use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Services\MonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly MonitoringService $monitoringService,
    ) {}

    /**
     * Halaman monitoring sesi siswa.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Selaraskan status sesi dengan token yang sudah kedaluwarsa.
        $this->monitoringService->markExpiredSessions($user);

        $filter = [
            'status' => $request->input('status'),
            'exam_url_id' => $request->input('exam_url_id') ? (int) $request->input('exam_url_id') : null,
        ];

        return view('monitoring.index', [
            'summary' => $this->monitoringService->summaryFor($user),
            'sessions' => $this->monitoringService->sessionsFor($user, $filter),
            'examUrls' => ExamUrl::query()->where('user_id', $user->id)->orderBy('exam_name')->get(),
            'filter' => $filter,
        ]);
    }

    /**
     * Feed JSON untuk polling.
     */
    public function feed(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->monitoringService->feedFor($request->user()),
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
