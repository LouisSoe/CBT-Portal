<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateSubscriptionRequest;
use App\Models\PlanOption;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
    ) {}

    /**
     * Daftar paket yang tersedia untuk dibeli.
     */
    public function plans(): View
    {
        return view('subscriptions.plans', [
            'plans' => PlanOption::query()->active()->orderBy('duration_hours')->get(),
        ]);
    }

    /**
     * Halaman checkout untuk satu paket.
     */
    public function checkout(PlanOption $plan): View|RedirectResponse
    {
        if (! $plan->is_active) {
            return redirect()
                ->route('plans.index')
                ->with('error', 'Paket ini sedang tidak tersedia.');
        }

        return view('subscriptions.checkout', [
            'plan' => $plan,
            'paymentMethods' => self::PAYMENT_METHODS,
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
    public function index(): View
    {
        $subscriptions = auth()->user()
            ->subscriptions()
            ->with('planOption')
            ->withCount('activationSessions')
            ->orderByDesc('created_at')
            ->get();

        return view('subscriptions.index', [
            'subscriptions' => $subscriptions,
            'tokenAktif' => $subscriptions->first(fn (Subscription $s) => $s->isTokenUsable()),
        ]);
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
