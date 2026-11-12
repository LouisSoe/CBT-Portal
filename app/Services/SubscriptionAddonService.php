<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Subscription;
use App\Models\SubscriptionAddon;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionAddonService
{
    /**
     * Daftar opsi addon durasi.
     *
     * @var array<int, array{label: string, price: int, minutes: int, desc: string}>
     */
    public const DURATION_OPTIONS = [
        30 => [
            'label' => '+30 Menit',
            'price' => 3000,
            'minutes' => 30,
            'desc' => 'Cocok untuk tambahan waktu darurat di kelas',
        ],
        60 => [
            'label' => '+1 Jam (60 Menit)',
            'price' => 5000,
            'minutes' => 60,
            'desc' => 'Cukup untuk 1 sesi ujian tambahan',
        ],
        120 => [
            'label' => '+2 Jam (120 Menit)',
            'price' => 8000,
            'minutes' => 120,
            'desc' => 'Perpanjangan hingga akhir sesi hari sekolah',
        ],
    ];

    /**
     * Daftar opsi addon kuota siswa.
     *
     * @var array<int, array{label: string, price: int, students: int, desc: string}>
     */
    public const QUOTA_OPTIONS = [
        10 => [
            'label' => '+10 Siswa',
            'price' => 5000,
            'students' => 10,
            'desc' => 'Untuk siswa susulan atau kelas tambahan kecil',
        ],
        25 => [
            'label' => '+25 Siswa',
            'price' => 10000,
            'students' => 25,
            'desc' => 'Muat hingga 1 rombel tambahan',
        ],
        50 => [
            'label' => '+50 Siswa',
            'price' => 18000,
            'students' => 50,
            'desc' => 'Kapasitas besar untuk rombel gabungan',
        ],
        0 => [
            'label' => 'Upgrade ke Siswa Tanpa Batas (Unlimited)',
            'price' => 20000,
            'students' => 0,
            'desc' => 'Bebas seluruh siswa masuk tanpa batas kuota',
        ],
    ];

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
                    'bill_info2' => 'Top-up Token CBT',
                ],
            ],
            default => throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran tidak valid.',
            ]),
        };
    }

    /**
     * Buat pesanan top-up melalui Midtrans (status pending, data token belum berubah).
     *
     * @param  array<string, mixed>  $data
     */
    public function createAddonOrder(
        User $user,
        Subscription $subscription,
        array $data
    ): SubscriptionAddon {
        $durationOption = isset($data['duration_option']) ? (int) $data['duration_option'] : 0;
        $quotaOption = $data['quota_option'] ?? 'none';
        $paymentMethod = $data['payment_method'] ?? 'bca_va';

        $extraMinutes = 0;
        $extraStudents = 0;
        $durationPrice = 0;
        $quotaPrice = 0;
        $isUnlimited = false;
        $itemDetails = [];

        if ($durationOption > 0) {
            $opt = self::DURATION_OPTIONS[$durationOption] ?? throw ValidationException::withMessages([
                'duration_option' => 'Pilihan durasi tambahan tidak valid.',
            ]);
            $extraMinutes = $opt['minutes'];
            $durationPrice = $opt['price'];
            $itemDetails[] = [
                'id' => 'ADDON-DUR-'.$extraMinutes,
                'price' => $durationPrice,
                'quantity' => 1,
                'name' => 'Top-up Durasi: '.$opt['label'],
            ];
        }

        if ($quotaOption !== 'none' && $quotaOption !== null && $quotaOption !== '') {
            if ($quotaOption === 'unlimited' || $quotaOption === '0' || $quotaOption === 0) {
                $opt = self::QUOTA_OPTIONS[0];
                $isUnlimited = true;
                $quotaPrice = $opt['price'];
                $itemDetails[] = [
                    'id' => 'ADDON-QUOTA-UNLIMITED',
                    'price' => $quotaPrice,
                    'quantity' => 1,
                    'name' => 'Top-up Kuota: '.$opt['label'],
                ];
            } else {
                $intQuota = (int) $quotaOption;
                $opt = self::QUOTA_OPTIONS[$intQuota] ?? throw ValidationException::withMessages([
                    'quota_option' => 'Pilihan kuota siswa tidak valid.',
                ]);
                $extraStudents = $opt['students'];
                $quotaPrice = $opt['price'];
                $itemDetails[] = [
                    'id' => 'ADDON-QUOTA-'.$extraStudents,
                    'price' => $quotaPrice,
                    'quantity' => 1,
                    'name' => 'Top-up Kuota: '.$opt['label'],
                ];
            }
        }

        $totalAmount = $durationPrice + $quotaPrice;
        if ($totalAmount <= 0) {
            throw ValidationException::withMessages([
                'addon_selection' => 'Silakan pilih minimal salah satu paket tambahan (durasi atau kuota siswa).',
            ]);
        }

        $type = match (true) {
            $extraMinutes > 0 && ($extraStudents > 0 || $isUnlimited) => 'combo',
            $extraMinutes > 0 => 'extra_duration',
            $isUnlimited => 'upgrade_unlimited',
            default => 'extra_students',
        };

        $notes = [];
        if ($extraMinutes > 0) {
            $notes[] = "Tambah durasi {$extraMinutes} menit";
        }
        if ($isUnlimited) {
            $notes[] = 'Upgrade ke Unlimited siswa';
        } elseif ($extraStudents > 0) {
            $notes[] = "Tambah kuota {$extraStudents} siswa";
        }
        $notesStr = implode(' & ', $notes);

        $orderId = 'TOPUP-'.strtoupper(bin2hex(random_bytes(6)));

        $chargePayload = array_merge([
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $totalAmount,
            ],
            'customer_details' => [
                'first_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
            ],
            'item_details' => $itemDetails,
            'custom_expiry' => [
                'order_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'expiry_duration' => 120,
                'unit' => 'minute',
            ],
        ], $this->paymentMethodPayload($paymentMethod));

        $vaNumber = null;
        if (empty(config('midtrans.server_key'))) {
            // Simulasi lokal bila server_key belum dikonfigurasi di .env
            $bankCode = match ($paymentMethod) {
                'bri_va' => '002',
                'mandiri_va' => '008',
                default => '014',
            };
            $vaNumber = $bankCode.random_int(1000000000, 9999999999);
        } else {
            $chargeResult = $this->midtransService->createCharge($chargePayload);
            $vaNumber = $chargeResult['va_numbers'][0]['va_number']
                ?? $chargeResult['bill_key']
                ?? $chargeResult['permata_va_number']
                ?? null;
        }

        return DB::transaction(function () use (
            $subscription,
            $user,
            $orderId,
            $type,
            $extraMinutes,
            $extraStudents,
            $totalAmount,
            $paymentMethod,
            $vaNumber,
            $notesStr
        ): SubscriptionAddon {
            return SubscriptionAddon::create([
                'subscription_id' => $subscription->id,
                'user_id' => $user->id,
                'order_id' => $orderId,
                'type' => $type,
                'extra_minutes' => $extraMinutes,
                'extra_students' => $extraStudents,
                'amount' => $totalAmount,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'va_number' => $vaNumber,
                'notes' => $notesStr,
            ]);
        });
    }

    /**
     * Terapkan efek addon (durasi / kuota) pada subscription saat status lunas.
     */
    public function applyAddonPayment(SubscriptionAddon $addon): void
    {
        if ($addon->isPaid()) {
            return;
        }

        DB::transaction(function () use ($addon) {
            $addon->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $subscription = $addon->subscription;

            if ($addon->extra_minutes > 0) {
                $subscription->extendDuration($addon->extra_minutes);
            }

            if ($addon->type === 'upgrade_unlimited' || str_contains(strtolower($addon->notes ?? ''), 'unlimited')) {
                $subscription->upgradeToUnlimitedStudents();
            } elseif ($addon->extra_students > 0) {
                $subscription->addStudentQuota($addon->extra_students);
            }

            ActivityLog::create([
                'user_id' => $addon->user_id,
                'action_type' => 'subscription_addon_applied',
                'description' => "Pengguna \"{$addon->user?->full_name}\" menyelesaikan pembayaran top-up \"{$addon->typeLabel()}\" untuk token {$subscription->token}.",
                'subject_type' => Subscription::class,
                'subject_id' => $subscription->id,
            ]);
        });
    }

    /**
     * Sinkronisasi status addon langsung ke Midtrans atau simulasi lokal.
     */
    public function syncStatusFromMidtrans(SubscriptionAddon $addon): SubscriptionAddon
    {
        if ($addon->isPaid()) {
            return $addon;
        }

        if (empty(config('midtrans.server_key'))) {
            // Simulasi lokal otomatis lunas saat tombol cek ditekan
            $this->applyAddonPayment($addon);

            return $addon->fresh();
        }

        try {
            $status = $this->midtransService->getStatus($addon->order_id);
            $parsed = $this->midtransService->parseNotification($status);

            if (! $addon->va_number && ! empty($parsed['va_number'])) {
                $addon->update(['va_number' => $parsed['va_number']]);
            }

            match ($parsed['transaction_status'] ?? null) {
                'capture' => ($parsed['fraud_status'] ?? null) === 'accept'
                    ? $this->applyAddonPayment($addon)
                    : $addon->update(['status' => 'pending']),
                'settlement' => $this->applyAddonPayment($addon),
                'pending' => $addon->update(['status' => 'pending']),
                'deny', 'cancel', 'expire', 'failure' => $addon->update(['status' => 'failed']),
                default => null,
            };
        } catch (\Throwable $e) {
            report($e);
        }

        return $addon->fresh();
    }

    /**
     * Cari addon berdasarkan order_id untuk user terkait.
     */
    public function findForUser(User $user, string $orderId): SubscriptionAddon
    {
        $addon = SubscriptionAddon::query()
            ->where('order_id', $orderId)
            ->with(['subscription.planOption', 'user'])
            ->firstOrFail();

        $subscription = $addon->subscription;
        abort_unless(
            $addon->user_id === $user->id
            || $subscription->user_id === $user->id
            || $subscription->assigned_to_user_id === $user->id,
            403,
            'Anda tidak berhak mengakses pesanan ini.'
        );

        return $addon;
    }

    /**
     * Buat dan terapkan addon secara langsung (kompatibilitas darurat & simulasi pengujian).
     */
    public function createAndApplyAddon(
        User $user,
        Subscription $subscription,
        string $type,
        int $optionValue,
        string $paymentMethod = 'instant_simulation'
    ): SubscriptionAddon {
        return DB::transaction(function () use ($user, $subscription, $type, $optionValue, $paymentMethod): SubscriptionAddon {
            $extraMinutes = 0;
            $extraStudents = 0;
            $amount = 0;
            $notes = '';

            if ($type === 'extra_duration') {
                $option = self::DURATION_OPTIONS[$optionValue] ?? throw ValidationException::withMessages([
                    'option' => 'Pilihan durasi tambahan tidak valid.',
                ]);
                $extraMinutes = $option['minutes'];
                $amount = $option['price'];
                $notes = "Penambahan durasi {$extraMinutes} menit.";
            } elseif ($type === 'extra_students') {
                $option = self::QUOTA_OPTIONS[$optionValue] ?? throw ValidationException::withMessages([
                    'option' => 'Pilihan kuota siswa tidak valid.',
                ]);
                $extraStudents = $option['students'];
                $amount = $option['price'];
                if ($extraStudents === 0) {
                    $type = 'upgrade_unlimited';
                    $notes = 'Upgrade ke kuota siswa tanpa batas (unlimited).';
                } else {
                    $notes = "Penambahan kuota {$extraStudents} siswa.";
                }
            } else {
                throw ValidationException::withMessages([
                    'type' => 'Tipe addon tidak valid.',
                ]);
            }

            $orderId = 'ADDON-'.strtoupper(bin2hex(random_bytes(6)));

            $addon = SubscriptionAddon::create([
                'subscription_id' => $subscription->id,
                'user_id' => $user->id,
                'order_id' => $orderId,
                'type' => $type,
                'extra_minutes' => $extraMinutes,
                'extra_students' => $extraStudents,
                'amount' => $amount,
                'status' => 'paid',
                'payment_method' => $paymentMethod,
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            if ($extraMinutes > 0) {
                $subscription->extendDuration($extraMinutes);
            }

            if ($type === 'upgrade_unlimited') {
                $subscription->upgradeToUnlimitedStudents();
            } elseif ($extraStudents > 0) {
                $subscription->addStudentQuota($extraStudents);
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'subscription_addon_applied',
                'description' => "Pengguna \"{$user->full_name}\" menambahkan addon \"{$addon->typeLabel()}\" untuk token {$subscription->token}.",
                'subject_type' => Subscription::class,
                'subject_id' => $subscription->id,
            ]);

            return $addon;
        });
    }
}
