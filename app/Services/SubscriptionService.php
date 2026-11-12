<?php

namespace App\Services;

use App\Models\PlanOption;
use App\Models\Subscription;
use App\Models\SubscriptionAddon;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembelian token dan pemrosesan pembayaran.
 *
 * Satu subscription menghasilkan SATU token yang dipakai bersama
 * oleh seluruh siswa dalam satu kelas. Token tidak diikat ke perangkat
 * dan tanpa batas jumlah aktivasi; berlaku sampai token_expired_at.
 */
class SubscriptionService
{
    /**
     * Konfigurasi masa kedaluwarsa pembayaran (menit).
     */
    private const PAYMENT_EXPIRY_MINUTES = 120;

    public function __construct(
        private readonly MidtransService $midtransService,
    ) {}

    /**
     * Terjemahkan metode pembayaran menjadi payload Midtrans.
     *
     * @return array<string, mixed>
     */
    private function paymentMethodPayload(string $paymentMethod): array
    {
        return match ($paymentMethod) {
            'bca_va' => [
                'payment_type' => 'bank_transfer',
                'bank_transfer' => ['bank' => 'bca'],
            ],
            'bri_va' => [
                'payment_type' => 'bank_transfer',
                'bank_transfer' => ['bank' => 'bri'],
            ],
            'mandiri_va' => [
                'payment_type' => 'echannel',
                'echannel' => [
                    'bill_info1' => 'Pembayaran: '.config('app.name'),
                    'bill_info2' => 'Token CBT 1 Kelas',
                ],
            ],
            default => throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran tidak valid.',
            ]),
        };
    }

    /**
     * Buat pesanan dan minta nomor Virtual Account ke Midtrans.
     */
    public function createSubscription(User $user, array $data): Subscription
    {
        $planOption = PlanOption::query()->findOrFail($data['plan_option_id']);

        if (! $planOption->is_active) {
            throw ValidationException::withMessages([
                'plan_option_id' => 'Paket ini sedang tidak tersedia.',
            ]);
        }

        $paymentMethod = $data['payment_method'];
        $orderId = 'PORTAL-'.strtoupper(bin2hex(random_bytes(6)));

        $chargePayload = array_merge([
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round((float) $planOption->price),
            ],
            'customer_details' => [
                'first_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
            'item_details' => [
                [
                    'id' => 'PLAN-'.$planOption->id,
                    'price' => (int) round((float) $planOption->price),
                    'quantity' => 1,
                    'name' => $planOption->name,
                ],
            ],
            'custom_expiry' => [
                'order_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'expiry_duration' => self::PAYMENT_EXPIRY_MINUTES,
                'unit' => 'minute',
            ],
        ], $this->paymentMethodPayload($paymentMethod));

        $chargeResult = $this->midtransService->createCharge($chargePayload);

        $vaNumber = $chargeResult['va_numbers'][0]['va_number']
            ?? $chargeResult['bill_key']
            ?? $chargeResult['permata_va_number']
            ?? null;

        $scheduledStartAt = null;
        $scheduledEndAt = null;

        if (! empty($data['scheduled_date']) && ! empty($data['start_time'])) {
            $scheduledStartAt = Carbon::createFromFormat(
                'Y-m-d H:i',
                "{$data['scheduled_date']} {$data['start_time']}",
                config('app.timezone')
            );
        } elseif (! empty($data['scheduled_start_at'])) {
            $scheduledStartAt = Carbon::parse($data['scheduled_start_at']);
        }

        if ($scheduledStartAt) {
            $scheduledEndAt = $scheduledStartAt->copy()->addHours($planOption->duration_hours);
        }

        $examUrlId = ! empty($data['exam_url_id']) ? (int) $data['exam_url_id'] : null;

        return DB::transaction(function () use ($user, $planOption, $orderId, $paymentMethod, $vaNumber, $scheduledStartAt, $scheduledEndAt, $examUrlId) {
            return Subscription::create([
                'user_id' => $user->id,
                'plan_option_id' => $planOption->id,
                'exam_url_id' => $examUrlId,
                'max_students' => $planOption->max_students,
                'order_id' => $orderId,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'va_number' => $vaNumber,
                'amount' => $planOption->price,
                'scheduled_start_at' => $scheduledStartAt,
                'scheduled_end_at' => $scheduledEndAt,
            ]);
        });
    }

    /**
     * Ambil pesanan milik guru, menolak akses ke pesanan guru lain.
     */
    public function findForUser(User $user, string $orderId): Subscription
    {
        $subscription = Subscription::query()
            ->where('order_id', $orderId)
            ->with('planOption')
            ->firstOrFail();

        abort_unless($subscription->user_id === $user->id, 403, 'Anda tidak berhak mengakses pesanan ini.');

        return $subscription;
    }

    /**
     * Proses notifikasi pembayaran Midtrans (payload sudah dinormalisasi).
     *
     * Murni logika status tanpa panggilan jaringan, sehingga dapat diuji
     * langsung. Idempoten: notifikasi berulang untuk order_id yang sudah
     * lunas tidak akan membuat token baru.
     *
     * @param  array<string, mixed>  $notification
     */
    public function handlePaymentNotification(array $notification): void
    {
        if (empty($notification['order_id'])) {
            return;
        }

        DB::transaction(function () use ($notification) {
            $subscription = Subscription::query()
                ->where('order_id', $notification['order_id'])
                ->lockForUpdate()
                ->first();

            if (! $subscription) {
                $addon = SubscriptionAddon::query()
                    ->where('order_id', $notification['order_id'])
                    ->lockForUpdate()
                    ->first();

                if ($addon) {
                    if (! $addon->va_number && ! empty($notification['va_number'])) {
                        $addon->va_number = $notification['va_number'];
                    }

                    match ($notification['transaction_status'] ?? null) {
                        'capture' => ($notification['fraud_status'] ?? null) === 'accept'
                            ? app(SubscriptionAddonService::class)->applyAddonPayment($addon)
                            : $addon->update(['status' => 'pending']),
                        'settlement' => app(SubscriptionAddonService::class)->applyAddonPayment($addon),
                        'pending' => $addon->update(['status' => 'pending']),
                        'deny', 'cancel', 'expire', 'failure' => $addon->update(['status' => 'failed']),
                        default => null,
                    };
                }

                return;
            }

            if (! $subscription->va_number && ! empty($notification['va_number'])) {
                $subscription->va_number = $notification['va_number'];
            }

            match ($notification['transaction_status'] ?? null) {
                'capture' => ($notification['fraud_status'] ?? null) === 'accept'
                    ? $this->markAsPaid($subscription)
                    : $subscription->update(['status' => 'pending']),
                'settlement' => $this->markAsPaid($subscription),
                'pending' => $subscription->update(['status' => 'pending']),
                'deny', 'cancel', 'expire', 'failure' => $subscription->update(['status' => 'failed']),
                default => null,
            };
        });
    }

    /**
     * Titik masuk webhook: baca notifikasi Midtrans (dengan verifikasi status)
     * lalu proses.
     */
    public function handleMidtransNotification(): void
    {
        $this->handlePaymentNotification($this->midtransService->readNotification());
    }

    /**
     * Tandai lunas dan hasilkan satu token kelas.
     *
     * Pembuatan token dan penyimpanan dilakukan atomik: bila token bentrok
     * (sangat jarang karena 32 karakter acak), ulangi sampai 5 kali.
     */
    private function markAsPaid(Subscription $subscription): void
    {
        if ($subscription->status === 'paid') {
            return;
        }

        $durationHours = $subscription->planOption?->duration_hours ?? 1;
        $saved = false;
        $attempts = 0;

        while (! $saved && $attempts < 5) {
            try {
                $subscription->status = 'paid';
                $subscription->paid_at = now();
                $subscription->token = strtoupper(bin2hex(random_bytes(16)));
                if (! $subscription->scheduled_start_at) {
                    $subscription->scheduled_start_at = now();
                }
                if (! $subscription->scheduled_end_at) {
                    $subscription->scheduled_end_at = $subscription->scheduled_start_at->copy()->addHours($durationHours);
                }
                $subscription->token_expired_at = $subscription->scheduled_end_at;
                $subscription->save();
                $saved = true;
            } catch (UniqueConstraintViolationException) {
                $attempts++;
            }
        }

        if (! $saved) {
            throw new \RuntimeException('Gagal membuat token unik setelah beberapa percobaan.');
        }
    }

    /**
     * Cek status langsung ke Midtrans (dipakai tombol "Cek Status Pembayaran").
     */
    public function syncStatusFromMidtrans(Subscription $subscription): Subscription
    {
        if ($subscription->status === 'paid') {
            return $subscription;
        }

        try {
            $status = $this->midtransService->getStatus($subscription->order_id);
        } catch (\Throwable) {
            // Midtrans belum mengenal pesanan, atau jaringan bermasalah:
            // pertahankan status saat ini.
            return $subscription;
        }

        $this->handlePaymentNotification($this->midtransService->parseNotification($status));

        return $subscription->refresh();
    }
}
