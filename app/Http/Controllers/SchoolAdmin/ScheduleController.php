<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Tampilan kalender jadwal ujian untuk School Admin.
     */
    public function index(Request $request): View
    {
        $admin = $request->user();

        // Tentukan bulan yang dipilih (default: bulan ini)
        $monthInput = $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $prevMonth = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonth = $currentMonth->copy()->addMonth()->format('Y-m');

        // Batas grid kalender (Senin sampai Minggu)
        $startOfGrid = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endOfGrid = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        // Ambil ujian sekolah pada rentang grid kalender:
        // 1. Yang dibeli admin atau oleh guru sekolah
        // 2. Yang terjadwal pada rentang grid ATAU memiliki token aktif/lunas pada rentang grid
        $subscriptions = Subscription::query()
            ->where(function ($query) use ($admin) {
                $query->where('user_id', $admin->id);
                if ($admin->school_id) {
                    $query->orWhereHas('user', fn ($q) => $q->where('school_id', $admin->school_id))
                        ->orWhereHas('assignedTo', fn ($q) => $q->where('school_id', $admin->school_id));
                }
            })
            ->where(function ($query) use ($startOfGrid, $endOfGrid) {
                $query->where(function ($q) use ($startOfGrid, $endOfGrid) {
                    $q->whereNotNull('scheduled_start_at')
                        ->whereBetween('scheduled_start_at', [
                            $startOfGrid->copy()->startOfDay(),
                            $endOfGrid->copy()->endOfDay(),
                        ]);
                })->orWhere(function ($q) use ($startOfGrid, $endOfGrid) {
                    $q->whereNull('scheduled_start_at')
                        ->where(function ($sq) {
                            $sq->where('status', 'paid')
                                ->orWhereNotNull('token');
                        })
                        ->where(function ($sq) use ($startOfGrid, $endOfGrid) {
                            $sq->whereBetween('paid_at', [
                                $startOfGrid->copy()->startOfDay(),
                                $endOfGrid->copy()->endOfDay(),
                            ])->orWhere(function ($ssq) use ($startOfGrid, $endOfGrid) {
                                $ssq->whereNull('paid_at')
                                    ->whereBetween('created_at', [
                                        $startOfGrid->copy()->startOfDay(),
                                        $endOfGrid->copy()->endOfDay(),
                                    ]);
                            });
                        });
                });
            })
            ->with(['planOption', 'assignedTo', 'examUrl'])
            ->get()
            ->sortBy(fn (Subscription $s) => $s->scheduled_start_at ?? $s->paid_at ?? $s->created_at);

        // Kelompokkan per tanggal Y-m-d
        $examsByDate = $subscriptions->groupBy(function (Subscription $subscription) {
            $date = $subscription->scheduled_start_at ?? $subscription->paid_at ?? $subscription->created_at;

            return $date ? $date->format('Y-m-d') : now()->format('Y-m-d');
        });

        // 5 Ujian mendatang untuk widget ringkasan
        $upcomingExams = Subscription::query()
            ->where(function ($query) use ($admin) {
                $query->where('user_id', $admin->id);
                if ($admin->school_id) {
                    $query->orWhereHas('user', fn ($q) => $q->where('school_id', $admin->school_id))
                        ->orWhereHas('assignedTo', fn ($q) => $q->where('school_id', $admin->school_id));
                }
            })
            ->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNotNull('scheduled_end_at')
                        ->where('scheduled_end_at', '>=', now());
                })->orWhere(function ($sq) {
                    $sq->whereNotNull('token_expired_at')
                        ->where('token_expired_at', '>=', now());
                })->orWhere(function ($sq) {
                    $sq->where('status', 'paid')
                        ->where(function ($ssq) {
                            $ssq->where('paid_at', '>=', now()->subHours(24))
                                ->orWhere('created_at', '>=', now()->subHours(24));
                        });
                });
            })
            ->with(['planOption', 'assignedTo', 'examUrl'])
            ->get()
            ->sortBy(fn (Subscription $s) => $s->scheduled_start_at ?? $s->paid_at ?? $s->created_at)
            ->take(5);

        return view('school.schedules.index', [
            'currentMonth' => $currentMonth,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'startOfGrid' => $startOfGrid,
            'endOfGrid' => $endOfGrid,
            'examsByDate' => $examsByDate,
            'upcomingExams' => $upcomingExams,
            'school' => $admin->school,
        ]);
    }
}
