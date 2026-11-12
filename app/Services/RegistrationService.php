<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PlanOption;
use App\Models\PromotionalCampaign;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * Daftarkan guru baru secara mandiri.
     * Jika ada kampanye promo trial yang sedang aktif (live), guru otomatis mendapatkan 1 token trial.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => 'teacher',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action_type' => 'teacher_registered',
                'description' => "Guru \"{$user->full_name}\" (@{$user->username}) mendaftar akun baru.",
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);

            // Cek apakah ada kampanye promosi pendaftaran yang sedang aktif
            $campaign = PromotionalCampaign::query()
                ->registrationTrial()
                ->live()
                ->latest('id')
                ->first();

            if ($campaign) {
                $this->grantCampaignTrialSubscription($user, $campaign);
            }

            return $user;
        });
    }

    /**
     * Berikan 1 Token Ujian Gratis berdasarkan kampanye promosi yang aktif.
     */
    public function grantCampaignTrialSubscription(User $user, PromotionalCampaign $campaign): Subscription
    {
        $durationHours = $campaign->duration_hours ?? 2;
        $maxStudents = $campaign->max_students ?? 40;

        $plan = $campaign->planOption;
        if (! $plan) {
            $plan = PlanOption::query()
                ->where('duration_hours', $durationHours)
                ->where('billing_type', PlanOption::BILLING_ONE_TIME)
                ->where('is_active', true)
                ->first();
        }

        if (! $plan) {
            $plan = PlanOption::create([
                'name' => 'Paket Uji Coba Gratis (Trial)',
                'duration_hours' => $durationHours,
                'max_students' => $maxStudents,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 0,
                'is_active' => true,
                'description' => "Token promo gratis 1 sesi ujian (maks. {$maxStudents} siswa, durasi {$durationHours} jam).",
            ]);
        }

        $tokenCode = strtoupper(bin2hex(random_bytes(16)));

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_option_id' => $plan->id,
            'max_students' => $maxStudents,
            'order_id' => 'TRIAL-'.strtoupper(bin2hex(random_bytes(6))),
            'token' => $tokenCode,
            'token_expired_at' => null,
            'scheduled_start_at' => null,
            'scheduled_end_at' => null,
            'status' => 'paid',
            'payment_method' => 'trial_bonus',
            'amount' => 0,
            'paid_at' => now(),
        ]);

        $campaign->increment('claimed_count');

        ActivityLog::create([
            'user_id' => $user->id,
            'action_type' => 'trial_granted',
            'description' => "Guru \"{$user->full_name}\" menerima 1 Token Ujian Gratis dari promo \"{$campaign->name}\" (Maks. {$maxStudents} Siswa, durasi {$durationHours} jam). Menunggu penentuan jadwal ujian.",
            'subject_type' => Subscription::class,
            'subject_id' => $subscription->id,
        ]);

        return $subscription;
    }

    /**
     * Fallback / helper manual untuk memberikan token trial jika dibutuhkan.
     */
    public function grantTrialSubscription(User $user, int $durationHours = 2, int $maxStudents = 40): Subscription
    {
        $campaign = PromotionalCampaign::query()
            ->registrationTrial()
            ->live()
            ->first();

        if ($campaign) {
            return $this->grantCampaignTrialSubscription($user, $campaign);
        }

        // Jika tidak ada kampanye terdaftar, buat kampanye ad-hoc atau buat langsung
        $plan = PlanOption::query()
            ->where('duration_hours', $durationHours)
            ->where('billing_type', PlanOption::BILLING_ONE_TIME)
            ->where('is_active', true)
            ->first();

        if (! $plan) {
            $plan = PlanOption::create([
                'name' => 'Paket Uji Coba Gratis (Trial)',
                'duration_hours' => $durationHours,
                'max_students' => $maxStudents,
                'billing_type' => PlanOption::BILLING_ONE_TIME,
                'price' => 0,
                'is_active' => true,
                'description' => "Token uji coba gratis 1 sesi ujian (maks. {$maxStudents} siswa, durasi {$durationHours} jam).",
            ]);
        }

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_option_id' => $plan->id,
            'max_students' => $maxStudents,
            'order_id' => 'TRIAL-'.strtoupper(bin2hex(random_bytes(6))),
            'token' => strtoupper(bin2hex(random_bytes(16))),
            'token_expired_at' => null,
            'scheduled_start_at' => null,
            'scheduled_end_at' => null,
            'status' => 'paid',
            'payment_method' => 'trial_bonus',
            'amount' => 0,
            'paid_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'action_type' => 'trial_granted',
            'description' => "Guru \"{$user->full_name}\" menerima 1 Token Ujian Gratis (Trial {$maxStudents} Siswa, durasi {$durationHours} jam). Menunggu penentuan jadwal ujian.",
            'subject_type' => Subscription::class,
            'subject_id' => $subscription->id,
        ]);

        return $subscription;
    }
}
