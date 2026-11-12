<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateSubscriptionRequest;
use App\Models\PlanOption;
use App\Models\Subscription;
use App\Services\ExamTokenService;
use App\Services\SubscriptionAddonService;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Daftar metode pembayaran yang didukung.
     *
     * @var array<string, array{label: string, icon: string, description: string}>
     */
    public const PAYMENT_METHODS = [
        'bca_va' => [
            'label' => 'BCA Virtual Account',
            'icon' => 'bi-bank',
            'description' => 'Transfer via ATM atau m-Banking BCA',
        ],
        'bri_va' => [
            'label' => 'BRI Virtual Account',
            'icon' => 'bi-bank',
            'description' => 'Transfer via ATM atau m-Banking BRI',
        ],
        'mandiri_va' => [
            'label' => 'Mandiri E-Channel',
            'icon' => 'bi-bank',
            'description' => 'Bayar lewat Mandiri Online / ATM',
        ],
    ];

    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly ExamTokenService $examTokenService,
    ) {}

    /**
     * Daftar paket yang tersedia untuk dibeli oleh guru.
     * Hanya menampilkan paket per sesi / jam (one_time).
     */
    public function plans(): View
    {
        return view('subscriptions.plans', [
            'plans' => PlanOption::query()->active()->oneTime()->orderBy('duration_hours')->get(),
        ]);
    }

    /**
     * Halaman checkout untuk satu paket.
     */
    public function checkout(PlanOption $plan): View|RedirectResponse
    {
        if (! $plan->is_active || $plan->isAnnualSchool()) {
            return redirect()
                ->route('plans.index')
                ->with('error', 'Paket ini sedang tidak tersedia untuk akun guru.');
        }

        return view('subscriptions.checkout', [
            'plan' => $plan,
            'paymentMethods' => self::PAYMENT_METHODS,
            'examUrls' => auth()->user()->examUrls()->active()->orderBy('exam_name')->get(),
        ]);
    }

    /**
     * Buat pesanan, lalu arahkan ke halaman pembayaran.
     */
    public function store(CreateSubscriptionRequest $request, PlanOption $plan): RedirectResponse
    {
        $subscription = $this->subscriptionService->createSubscription(
            $request->user(),
            $request->validated() + ['plan_option_id' => $plan->id],
        );

        return redirect()
            ->route('subscriptions.show', $subscription->order_id)
            ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    /**
     * Riwayat langganan dan token milik guru.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();

        $subscriptions = Subscription::query()
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('assigned_to_user_id', $user->id);
            })
            ->with(['planOption', 'examUrl', 'user.school'])
            ->withCount('activationSessions')
            ->orderByDesc('created_at')
            ->get();

        $usableSubscriptions = $subscriptions->filter(fn (Subscription $s) => $s->isTokenUsable());
        $examUrls = $user->examUrls()->active()->orderBy('exam_name')->get();

        // Tentukan ujian yang sedang dipilih
        $selectedExamUrlId = null;
        if ($request->filled('exam_url_id')) {
            $selectedExamUrlId = (int) $request->input('exam_url_id');
        } elseif ($usableSubscriptions->isNotEmpty()) {
            $firstWithExam = $usableSubscriptions->firstWhere('exam_url_id', '!=', null);
            $selectedExamUrlId = $firstWithExam?->exam_url_id;
        }

        // Koleksi token aktif yang sesuai ujian yang dipilih (atau seluruh token aktif jika semua ujian)
        $activeTokens = $usableSubscriptions;
        if ($selectedExamUrlId) {
            $activeTokens = $usableSubscriptions->where('exam_url_id', $selectedExamUrlId)->values();
        }

        $tokenAktif = $activeTokens->first() ?? $usableSubscriptions->first();

        $selectedExam = $selectedExamUrlId ? $examUrls->firstWhere('id', $selectedExamUrlId) : $tokenAktif?->examUrl;

        $activeViolationToken = $this->examTokenService->getActiveViolationToken($user, $selectedExamUrlId);
        $activeExitToken = $this->examTokenService->getActiveExitToken($user, $selectedExamUrlId);
        $recentExamTokens = $this->examTokenService->getRecentTokens($user, 10, $selectedExamUrlId);

        return view('subscriptions.index', [
            'subscriptions' => $subscriptions,
            'usableSubscriptions' => $usableSubscriptions,
            'activeTokens' => $activeTokens,
            'tokenAktif' => $tokenAktif,
            'examUrls' => $examUrls,
            'selectedExamUrlId' => $selectedExamUrlId,
            'selectedExam' => $selectedExam,
            'activeViolationToken' => $activeViolationToken,
            'activeExitToken' => $activeExitToken,
            'recentExamTokens' => $recentExamTokens,
        ]);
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
     * Dapatkan status terkini token pengawas (violation & exit) untuk update live di antarmuka.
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
                'is_active' => $violation->is_active,
                'used_at' => $violation->used_at?->translatedFormat('d M Y, H:i:s'),
                'expires_at' => $violation->expires_at?->translatedFormat('d M Y, H:i:s'),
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
     * Pasangkan atau ubah URL ujian yang terikat pada token.
     */
    public function assignExam(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $subscription->user_id === $user->id || $subscription->assigned_to_user_id === $user->id,
            403,
            'Anda tidak berhak mengubah token ini.'
        );

        if (! $subscription->isTokenUsable()) {
            if ($subscription->status === 'paid' && $subscription->token_expired_at?->isPast()) {
                $subscription->update(['status' => 'expired']);
            }

            return back()->with('error', 'Token sudah kedaluwarsa atau belum aktif, sehingga tidak dapat dipasangkan ke ujian.');
        }

        $data = $request->validate([
            'exam_url_id' => [
                'nullable',
                'integer',
                Rule::exists('exam_urls', 'id')->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                    if ($user->school_id) {
                        $query->orWhere('school_id', $user->school_id);
                    }
                }),
            ],
        ], [
            'exam_url_id.exists' => 'URL ujian tidak ditemukan atau bukan milik Anda/sekolah Anda.',
        ]);

        $subscription->update([
            'exam_url_id' => $data['exam_url_id'] ?? null,
        ]);

        if ($subscription->exam_url_id) {
            $examName = $subscription->examUrl?->exam_name;

            return back()->with('success', "Token berhasil dihubungkan ke ujian \"{$examName}\".");
        }

        return back()->with('success', 'Hubungan ujian pada token ini telah dilepas.');
    }

    /**
     * Atur atau perbarui jadwal pelaksanaan ujian untuk token (misal: aktifkan 2 jam token trial).
     */
    public function updateSchedule(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $subscription->user_id === $user->id || $subscription->assigned_to_user_id === $user->id,
            403,
            'Anda tidak berhak mengubah jadwal token ini.'
        );

        if ($subscription->token_expired_at && $subscription->token_expired_at->isPast()) {
            return back()->with('error', 'Token yang sudah selesai atau kedaluwarsa tidak dapat dijadwalkan ulang.');
        }

        $durationHours = $subscription->planOption?->duration_hours ?? 2;

        if ($request->boolean('start_now')) {
            $startAt = now();
            $endAt = $startAt->copy()->addHours($durationHours);

            $subscription->update([
                'scheduled_start_at' => $startAt,
                'scheduled_end_at' => $endAt,
                'token_expired_at' => $endAt,
            ]);

            return back()->with('success', "Ujian telah dimulai sekarang! Token aktif selama {$durationHours} jam (berakhir pukul {$endAt->format('H:i')} WIB).");
        }

        $data = $request->validate([
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
        ], [
            'scheduled_date.required' => 'Tanggal ujian wajib diisi.',
            'scheduled_date.after_or_equal' => 'Tanggal ujian tidak boleh di masa lalu.',
            'start_time.required' => 'Jam mulai ujian wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid (HH:mm).',
        ]);

        $startAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            "{$data['scheduled_date']} {$data['start_time']}",
            config('app.timezone')
        );

        $endAt = $startAt->copy()->addHours($durationHours);

        $subscription->update([
            'scheduled_start_at' => $startAt,
            'scheduled_end_at' => $endAt,
            'token_expired_at' => $endAt,
        ]);

        return back()->with('success', "Jadwal ujian berhasil disimpan: {$startAt->translatedFormat('d M Y, H:i')} - {$endAt->format('H:i')} WIB (Durasi {$durationHours} Jam).");
    }

    /**
     * Perpanjang durasi token secara darurat (+5 menit gratis, maksimal 1x).
     */
    public function extendEmergency(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $subscription->user_id === $user->id || $subscription->assigned_to_user_id === $user->id,
            403,
            'Anda tidak berhak mengubah token ini.'
        );

        if (! $subscription->canExtendEmergency()) {
            return back()->with('error', 'Perpanjangan darurat +5 menit hanya dapat digunakan dalam 30 menit pertama setelah token kedaluwarsa dan belum pernah dipakai sebelumnya.');
        }

        $subscription->extendEmergency(5);

        return back()->with('success', 'Waktu ujian berhasil diperpanjang +5 menit gratis! Siswa dapat langsung melanjutkan ujian dengan token yang sama.');
    }

    /**
     * Beli paket addon (tambah durasi atau kuota siswa) untuk token yang sudah ada.
     */
    public function purchaseAddon(
        Request $request,
        Subscription $subscription,
        SubscriptionAddonService $addonService
    ): RedirectResponse {
        $user = auth()->user();
        abort_unless(
            $subscription->user_id === $user->id || $subscription->assigned_to_user_id === $user->id,
            403,
            'Anda tidak berhak mengubah token ini.'
        );

        // Kompatibilitas mundur untuk request satu tipe langsung
        if ($request->filled('type') && $request->filled('option_value')) {
            $validated = $request->validate([
                'type' => ['required', 'string', 'in:extra_duration,extra_students'],
                'option_value' => ['required', 'integer'],
            ], [
                'type.required' => 'Tipe paket tambahan wajib dipilih.',
                'option_value.required' => 'Pilihan paket tambahan wajib dipilih.',
            ]);

            $addon = $addonService->createAndApplyAddon(
                $user,
                $subscription,
                $validated['type'],
                (int) $validated['option_value']
            );

            return back()->with('success', "Paket tambahan \"{$addon->typeLabel()}\" berhasil diaktifkan pada token {$subscription->token}!");
        }

        // Alur pesanan top-up Midtrans (pilihan durasi dan/atau kuota)
        $data = $request->validate([
            'duration_option' => ['nullable', 'integer', 'in:0,30,60,120'],
            'quota_option' => ['nullable', 'string', 'in:none,10,25,50,unlimited,0'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(self::PAYMENT_METHODS))],
        ], [
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $hasDuration = ! empty($data['duration_option']) && (int) $data['duration_option'] > 0;
        $hasQuota = ! empty($data['quota_option']) && $data['quota_option'] !== 'none';

        if (! $hasDuration && ! $hasQuota) {
            return back()->with('error', 'Silakan pilih minimal salah satu paket tambahan (durasi atau kuota siswa).');
        }

        $addon = $addonService->createAddonOrder($user, $subscription, $data);

        return redirect()
            ->route('subscriptions.addons.show', $addon->order_id)
            ->with('success', 'Pesanan top-up berhasil dibuat! Silakan selesaikan pembayaran untuk mengaktifkan perubahan.');
    }

    /**
     * Detail pesanan dan konfirmasi pembayaran top-up via Midtrans.
     */
    public function showAddon(string $orderId, SubscriptionAddonService $addonService): View
    {
        $addon = $addonService->findForUser(auth()->user(), $orderId);

        return view('subscriptions.addon_show', [
            'addon' => $addon,
            'subscription' => $addon->subscription,
            'paymentMethods' => self::PAYMENT_METHODS,
        ]);
    }

    /**
     * Cek status pembayaran top-up langsung ke Midtrans atau sinkronisasi lokal.
     */
    public function checkAddonStatus(string $orderId, SubscriptionAddonService $addonService): RedirectResponse
    {
        $addon = $addonService->findForUser(auth()->user(), $orderId);
        $addon = $addonService->syncStatusFromMidtrans($addon);

        return match ($addon->status) {
            'paid' => redirect()
                ->route('subscriptions.addons.show', $addon->order_id)
                ->with('success', 'Pembayaran diterima! Kuota / waktu tambahan telah berhasil diterapkan ke token.'),
            'failed' => redirect()
                ->route('subscriptions.addons.show', $addon->order_id)
                ->with('error', 'Pembayaran gagal atau kedaluwarsa. Silakan lakukan pemesanan ulang.'),
            default => redirect()
                ->route('subscriptions.addons.show', $addon->order_id)
                ->with('info', 'Pembayaran belum kami terima. Pastikan transfer sudah dilakukan lalu coba lagi.'),
        };
    }

    /**
     * Detail pesanan/pembayaran.
     */
    public function show(string $orderId): View
    {
        $subscription = $this->subscriptionService->findForUser(auth()->user(), $orderId);

        return view('subscriptions.show', [
            'subscription' => $subscription,
            'paymentMethods' => self::PAYMENT_METHODS,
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
                ->route('subscriptions.show', $subscription->order_id)
                ->with('success', 'Pembayaran diterima! Token kelas Anda sudah aktif.'),
            'failed' => redirect()
                ->route('subscriptions.show', $subscription->order_id)
                ->with('error', 'Pembayaran gagal atau kedaluwarsa. Silakan buat pesanan baru.'),
            default => redirect()
                ->route('subscriptions.show', $subscription->order_id)
                ->with('info', 'Pembayaran belum kami terima. Pastikan Anda sudah membayar, lalu coba lagi.'),
        };
    }

    /**
     * Webhook notifikasi Midtrans (tanpa autentikasi, tanpa CSRF).
     */
    public function webhook(): JsonResponse
    {
        try {
            $this->subscriptionService->handleMidtransNotification();
        } catch (\Throwable $e) {
            // Midtrans tetap harus menerima 200 agar tidak mengulang tanpa henti.
            report($e);
        }

        return response()->json(['success' => true]);
    }
}
