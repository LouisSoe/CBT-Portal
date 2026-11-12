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
     * @var array<int, array{label: string, price: int, minutes: int}>
     */
    public const DURATION_OPTIONS = [
        30 => ['label' => '+30 Menit', 'price' => 3000, 'minutes' => 30],
        60 => ['label' => '+1 Jam (60 Menit)', 'price' => 5000, 'minutes' => 60],
        120 => ['label' => '+2 Jam (120 Menit)', 'price' => 8000, 'minutes' => 120],
    ];

    /**
     * Daftar opsi addon kuota siswa.
     *
     * @var array<int, array{label: string, price: int, students: int}>
     */
    public const QUOTA_OPTIONS = [
        10 => ['label' => '+10 Siswa', 'price' => 5000, 'students' => 10],
        25 => ['label' => '+25 Siswa', 'price' => 10000, 'students' => 25],
        50 => ['label' => '+50 Siswa', 'price' => 18000, 'students' => 50],
        0 => ['label' => 'Upgrade ke Siswa Tanpa Batas (Unlimited)', 'price' => 20000, 'students' => 0],
    ];

    /**
     * Buat dan terapkan addon pada subscription token yang dipilih.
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
