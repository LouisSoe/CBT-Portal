<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivationSession;
use App\Models\ExamUrl;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admin = $request->user();
        $schoolId = (int) $admin->school_id;

        $stats = [
            'total_guru' => User::query()
                ->where('school_id', $schoolId)
                ->where('is_school_admin', false)
                ->count(),
            'guru_aktif' => User::query()
                ->where('school_id', $schoolId)
                ->where('is_school_admin', false)
                ->where('status', 'active')
                ->count(),
            'total_exam_urls' => ExamUrl::query()
                ->where('school_id', $schoolId)
                ->count(),
            'sesi_hari_ini' => ActivationSession::query()
                ->where(function ($q) use ($schoolId) {
                    $q->whereHas('subscription.user', fn ($sub) => $sub->where('school_id', $schoolId))
                        ->orWhereHas('subscription.assignedTo', fn ($sub) => $sub->where('school_id', $schoolId));
                })
                ->whereDate('activated_at', today())
                ->count(),
            'total_token' => Subscription::query()
                ->where('user_id', $admin->id)
                ->where('status', 'paid')
                ->count(),
            'token_assigned' => Subscription::query()
                ->where('user_id', $admin->id)
                ->where('status', 'paid')
                ->whereNotNull('assigned_to_user_id')
                ->count(),
        ];

        $recentTokens = Subscription::query()
            ->where('user_id', $admin->id)
            ->with(['planOption', 'assignedTo', 'examUrl'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentTeachers = User::query()
            ->where('school_id', $schoolId)
            ->where('is_school_admin', false)
            ->latest('id')
            ->limit(5)
            ->get();

        return view('school.dashboard', [
            'school' => $admin->school,
            'stats' => $stats,
            'recentTokens' => $recentTokens,
            'recentTeachers' => $recentTeachers,
        ]);
    }
}
