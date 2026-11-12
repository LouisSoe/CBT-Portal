<?php

namespace App\Services;

use App\Models\ActivationSession;
use App\Models\ActivityLog;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdminService
{
    /**
     * Ambil data agregat statistik untuk dashboard admin.
     *
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        return [
            'total_guru' => User::query()->where('role', 'teacher')->count(),
            'guru_aktif' => User::query()->where('role', 'teacher')->where('status', 'active')->count(),
            'guru_nonaktif' => User::query()->where('role', 'teacher')->where('status', 'inactive')->count(),
            'total_subscriptions' => Subscription::query()->count(),
            'total_revenue' => (float) Subscription::query()->where('status', 'paid')->sum('amount'),
            'active_tokens' => Subscription::query()->paid()->where('token_expired_at', '>', now())->count(),
            'sesi_hari_ini' => ActivationSession::query()->whereDate('activated_at', today())->count(),
            'sesi_aktif' => ActivationSession::query()->where('status', 'masuk')->count(),
            'recent_activities' => ActivityLog::query()->with('user')->latest('id')->limit(8)->get(),
            'recent_subscriptions' => Subscription::query()->with(['user', 'planOption'])->latest('id')->limit(6)->get(),
        ];
    }

    /**
     * Dapatkan daftar pengguna (guru & admin) dengan filter dan pencarian.
     *
     * @param  array<string, mixed>  $filters
     */
    public function usersFor(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()
            ->withCount(['subscriptions', 'examUrls'])
            ->latest('id');

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Tambah akun guru/admin baru oleh administrator.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTeacher(array $data, User $admin): User
    {
        return DB::transaction(function () use ($data, $admin) {
            $user = User::create([
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => $data['role'] ?? 'teacher',
                'status' => $data['status'] ?? 'active',
                'email_verified_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => 'admin_create_teacher',
                'description' => "Admin \"{$admin->full_name}\" menambahkan akun pengguna baru: \"{$user->full_name}\" (@{$user->username}).",
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);

            return $user;
        });
    }

    /**
     * Perbarui data akun guru/admin oleh administrator.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTeacher(User $user, array $data, User $admin): User
    {
        if ($user->id === $admin->id) {
            if ($data['role'] !== $user->role) {
                abort(403, 'Anda tidak dapat mengubah role akun Anda sendiri.');
            }

            if ($data['status'] !== 'active') {
                abort(403, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
        }

        return DB::transaction(function () use ($user, $data, $admin) {
            $updatePayload = [
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['role'],
                'status' => $data['status'],
            ];

            if (! empty($data['password'])) {
                $updatePayload['password'] = $data['password'];
            }

            $user->update($updatePayload);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => 'admin_update_teacher',
                'description' => "Admin \"{$admin->full_name}\" memperbarui data akun: \"{$user->full_name}\" (@{$user->username}).",
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);

            return $user->refresh();
        });
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna. Admin tidak bisa menonaktifkan dirinya sendiri.
     */
    public function toggleTeacherStatus(User $user, User $admin, string $status): User
    {
        if ($status === 'inactive' && $user->id === $admin->id) {
            abort(403, 'Anda tidak dapat menonaktifkan akun administrator Anda sendiri.');
        }

        return DB::transaction(function () use ($user, $admin, $status) {
            $user->update(['status' => $status]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => $status === 'active' ? 'admin_activate_teacher' : 'admin_deactivate_teacher',
                'description' => "Admin \"{$admin->full_name}\" ".($status === 'active' ? 'mengaktifkan' : 'menonaktifkan')." akun: \"{$user->full_name}\" (@{$user->username}).",
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);

            return $user->refresh();
        });
    }

    /**
     * Dapatkan daftar seluruh subscription/token lintas guru dengan filter.
     *
     * @param  array<string, mixed>  $filters
     */
    public function subscriptionsFor(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Subscription::query()
            ->with(['user', 'planOption'])
            ->withCount('activationSessions')
            ->latest('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['plan_option_id'])) {
            $query->where('plan_option_id', $filters['plan_option_id']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                    ->orWhere('token', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('full_name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Batalkan status transaksi/token subscription.
     */
    public function cancelSubscription(Subscription $subscription, User $admin): Subscription
    {
        return DB::transaction(function () use ($subscription, $admin) {
            $subscription->update([
                'status' => 'cancelled',
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => 'admin_cancel_subscription',
                'description' => "Admin \"{$admin->full_name}\" membatalkan pesanan token #{$subscription->order_id}.",
                'subject_type' => Subscription::class,
                'subject_id' => $subscription->id,
            ]);

            return $subscription->refresh();
        });
    }

    /**
     * Override kuota siswa dan durasi kedaluwarsa token oleh admin / school admin.
     *
     * @param  array<string, mixed>  $data
     */
    public function overrideSubscription(Subscription $subscription, User $admin, array $data): Subscription
    {
        return DB::transaction(function () use ($subscription, $admin, $data): Subscription {
            $updatePayload = [];

            if (! empty($data['is_unlimited'])) {
                $updatePayload['max_students'] = 0;
            } elseif (array_key_exists('max_students', $data) && $data['max_students'] !== '') {
                $updatePayload['max_students'] = (int) $data['max_students'];
            }

            if (! empty($data['add_minutes'])) {
                $baseTime = ($subscription->token_expired_at && $subscription->token_expired_at->isFuture())
                    ? $subscription->token_expired_at
                    : now();

                $newExpiredAt = $baseTime->copy()->addMinutes((int) $data['add_minutes']);
                $updatePayload['token_expired_at'] = $newExpiredAt;
                $updatePayload['scheduled_end_at'] = $newExpiredAt;
                $updatePayload['status'] = 'paid';
            } elseif (! empty($data['token_expired_at'])) {
                $newExpiredAt = Carbon::parse($data['token_expired_at']);
                $updatePayload['token_expired_at'] = $newExpiredAt;
                $updatePayload['scheduled_end_at'] = $newExpiredAt;
                $updatePayload['status'] = 'paid';
            }

            if (! empty($data['status'])) {
                $updatePayload['status'] = $data['status'];
            }

            $subscription->update($updatePayload);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action_type' => 'admin_override_token',
                'description' => "Admin \"{$admin->full_name}\" mengubah kuota/durasi token {$subscription->token} (#{$subscription->order_id}).",
                'subject_type' => Subscription::class,
                'subject_id' => $subscription->id,
            ]);

            return $subscription->refresh();
        });
    }
}
