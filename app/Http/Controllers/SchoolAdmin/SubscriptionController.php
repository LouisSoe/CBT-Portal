<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SubscriptionController as BaseSubscriptionController;
use App\Http\Requests\CreateSubscriptionRequest;
use App\Models\ExamUrl;
use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AdminService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Modul langganan khusus school admin.
 *
 * School admin membeli token melalui sistem yang sama dengan guru biasa,
 * namun bisa mengassign token yang sudah dibeli ke guru-guru di sekolahnya.
 * Seluruh proses pembayaran tetap melalui Midtrans.
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly AdminService $adminService,
    ) {}

    /**
     * Daftar paket yang tersedia untuk admin sekolah.
     */
    public function plans(): View
    {
        return view('school.subscriptions.plans', [
            'annualPlans' => PlanOption::query()->active()->annualSchool()->orderBy('price')->get(),
            'hourlyPlans' => PlanOption::query()->active()->oneTime()->orderBy('duration_hours')->get(),
            'plans' => PlanOption::query()->active()->orderBy('price')->get(),
        ]);
    }

    /**
     * Halaman checkout — reuse view guru namun arahkan ke route school.
     */
    public function checkout(PlanOption $plan): View|RedirectResponse
    {
        if (! $plan->is_active) {
            return redirect()
                ->route('school.subscriptions.plans')
                ->with('error', 'Paket ini sedang tidak tersedia.');
        }

        $admin = auth()->user();
        $teachers = User::query()
            ->where('school_id', $admin->school_id)
            ->where('is_school_admin', false)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        return view('school.subscriptions.checkout', [
            'plan' => $plan,
            'paymentMethods' => BaseSubscriptionController::PAYMENT_METHODS,
            'teachers' => $teachers,
        ]);
    }

    /**
     * Buat pesanan subscription untuk school admin.
     */
    public function store(CreateSubscriptionRequest $request, PlanOption $plan): RedirectResponse
    {
        $subscription = $this->subscriptionService->createSubscription(
            $request->user(),
            $request->validated() + ['plan_option_id' => $plan->id],
        );

        return redirect()
            ->route('school.subscriptions.show', $subscription->order_id)
            ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    /**
     * Detail pesanan/pembayaran.
     */
    public function show(string $orderId): View
    {
        $subscription = $this->subscriptionService->findForUser(auth()->user(), $orderId);

        return view('school.subscriptions.show', [
            'subscription' => $subscription,
            'paymentMethods' => BaseSubscriptionController::PAYMENT_METHODS,
        ]);
    }

    /**
     * Cek status pembayaran langsung ke Midtrans.
     */
    public function checkStatus(string $orderId): RedirectResponse
    {
        $subscription = $this->subscriptionService->findForUser(auth()->user(), $orderId);
        $subscription = $this->subscriptionService->syncStatusFromMidtrans($subscription);

        return match ($subscription->status) {
            'paid' => redirect()
                ->route('school.subscriptions.show', $subscription->order_id)
                ->with('success', 'Pembayaran diterima! Token sudah aktif dan siap diassign ke guru.'),
            'failed' => redirect()
                ->route('school.subscriptions.show', $subscription->order_id)
                ->with('error', 'Pembayaran gagal atau kedaluwarsa. Silakan buat pesanan baru.'),
            default => redirect()
                ->route('school.subscriptions.show', $subscription->order_id)
                ->with('info', 'Pembayaran belum kami terima. Pastikan Anda sudah membayar, lalu coba lagi.'),
        };
    }

    /**
     * Daftar token yang dimiliki school admin + status assign ke guru dan tautan ujian.
     */
    public function index(): View
    {
        $admin = auth()->user();

        $subscriptions = Subscription::query()
            ->where('user_id', $admin->id)
            ->with(['planOption', 'assignedTo', 'examUrl'])
            ->withCount('activationSessions')
            ->orderByDesc('created_at')
            ->get();

        $teachers = User::query()
            ->where('school_id', $admin->school_id)
            ->where('is_school_admin', false)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        $examUrls = ExamUrl::query()
            ->where('school_id', $admin->school_id)
            ->orderBy('exam_name')
            ->get();

        return view('school.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'teachers' => $teachers,
            'examUrls' => $examUrls,
            'school' => $admin->school,
        ]);
    }

    /**
     * Assign token ke guru dan/atau URL ujian tertentu di sekolah.
     */
    public function assign(Request $request, Subscription $subscription): RedirectResponse
    {
        $admin = $request->user();

        abort_unless($subscription->user_id === $admin->id, 403, 'Anda tidak berhak mengubah token ini.');

        if (! $subscription->isPaid()) {
            return back()->with('error', 'Token belum aktif (pembayaran belum selesai).');
        }

        $validated = $request->validate([
            'assigned_to_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('school_id', $admin->school_id)
                    ->where('is_school_admin', false)
                    ->where('status', 'active'),
            ],
            'exam_url_id' => [
                'nullable',
                'integer',
                Rule::exists('exam_urls', 'id')
                    ->where('school_id', $admin->school_id),
            ],
        ], [
            'assigned_to_user_id.exists' => 'Guru tidak ditemukan atau bukan anggota sekolah Anda.',
            'exam_url_id.exists' => 'URL Ujian tidak ditemukan di Bank Soal sekolah Anda.',
        ]);

        $teacherId = $validated['assigned_to_user_id'] ?? null;
        $examUrlId = $validated['exam_url_id'] ?? null;

        $subscription->update([
            'assigned_to_user_id' => $teacherId,
            'exam_url_id' => $examUrlId,
        ]);

        $messages = [];
        if ($teacherId) {
            $teacher = User::find($teacherId);
            $messages[] = "ditugaskan ke {$teacher->full_name}";
        } else {
            $messages[] = 'assignment guru dilepas';
        }

        if ($examUrlId) {
            $examUrl = ExamUrl::find($examUrlId);
            $messages[] = "tertaut ke ujian \"{$examUrl->exam_name}\"";
        } else {
            $messages[] = 'mengikuti ujian aktif guru';
        }

        return back()->with('success', 'Token berhasil diperbarui: '.implode(' dan ', $messages).'.');
    }

    /**
     * Override kuota siswa dan masa berlaku token untuk sekolah.
     */
    public function override(Request $request, Subscription $subscription): RedirectResponse
    {
        $admin = auth()->user();
        $isSchoolToken = $subscription->user_id === $admin->id
            || ($subscription->user && $subscription->user->school_id === $admin->school_id)
            || ($subscription->assignedTo && $subscription->assignedTo->school_id === $admin->school_id);

        abort_unless($isSchoolToken, 403, 'Anda tidak berhak mengubah token ini.');

        $validated = $request->validate([
            'max_students' => ['nullable', 'integer', 'min:1'],
            'is_unlimited' => ['nullable', 'boolean'],
            'token_expired_at' => ['nullable', 'date'],
            'add_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'in:paid,pending,expired,cancelled'],
        ]);

        $this->adminService->overrideSubscription($subscription, $admin, $validated);

        return back()->with('success', "Kuota & durasi token {$subscription->token} (#{$subscription->order_id}) berhasil diperbarui.");
    }
}
