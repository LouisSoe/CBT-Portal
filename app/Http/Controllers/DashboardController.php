<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Services\ExamUrlService;
use App\Services\MonitoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ExamUrlService $examUrlService,
        private readonly MonitoringService $monitoringService,
    ) {}

    /**
     * Ringkasan untuk guru: token aktif, URL ujian, dan aktivitas terbaru.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $this->monitoringService->markExpiredSessions($user);

        $tokenAktif = Subscription::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->where('token_expired_at', '>', now())
            ->with('planOption')
            ->orderByDesc('token_expired_at')
            ->first();

        $jumlahUrlUjian = ExamUrl::query()->where('user_id', $user->id)->count();

        return view('dashboard.index', [
            'user' => $user,
            'activeExamUrl' => $this->examUrlService->activeFor($user),
            'tokenAktif' => $tokenAktif,
            'summary' => $this->monitoringService->summaryFor($user),
            'jumlahUrlUjian' => $jumlahUrlUjian,
            'sessions' => $this->monitoringService->sessionsFor($user, [], 8),
            'activityLogs' => ActivityLog::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }
}
