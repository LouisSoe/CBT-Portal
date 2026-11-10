<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SchoolTeacherService
{
    /**
     * Dapatkan daftar guru dalam sekolah tertentu dengan filter dan pencarian.
     *
     * @param  array<string, mixed>  $filters
     */
    public function teachersFor(User $schoolAdmin, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()
            ->where('school_id', $schoolAdmin->school_id)
            ->where('is_school_admin', false)
            ->withCount(['subscriptions', 'examUrls'])
            ->latest('id');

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
     * Daftarkan akun guru baru di bawah naungan sekolah admin.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTeacher(array $data, User $schoolAdmin): User
    {
        return DB::transaction(function () use ($data, $schoolAdmin) {
            $user = User::create([
                'school_id' => $schoolAdmin->school_id,
                'is_school_admin' => false,
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => 'teacher',
                'status' => $data['status'] ?? 'active',
                'email_verified_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $schoolAdmin->id,
                'action_type' => 'school_admin_create_teacher',
                'description' => "Admin Sekolah \"{$schoolAdmin->full_name}\" mendaftarkan guru baru: \"{$user->full_name}\" (@{$user->username}).",
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);

            return $user;
        });
    }

    /**
     * Perbarui data guru milik sekolah.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTeacher(User $teacher, array $data, User $schoolAdmin): User
    {
        $this->assertOwnedBySchool($schoolAdmin, $teacher);

        return DB::transaction(function () use ($teacher, $data, $schoolAdmin) {
            $payload = [
                'username' => $data['username'],
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $teacher->status,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $teacher->update($payload);

            ActivityLog::create([
                'user_id' => $schoolAdmin->id,
                'action_type' => 'school_admin_update_teacher',
                'description' => "Admin Sekolah \"{$schoolAdmin->full_name}\" memperbarui data guru: \"{$teacher->full_name}\" (@{$teacher->username}).",
                'subject_type' => User::class,
                'subject_id' => $teacher->id,
            ]);

            return $teacher;
        });
    }

    /**
     * Ubah status aktif/nonaktif guru.
     */
    public function toggleTeacherStatus(User $teacher, User $schoolAdmin, string $status): User
    {
        $this->assertOwnedBySchool($schoolAdmin, $teacher);

        $teacher->update(['status' => $status]);

        $statusLabel = $status === 'active' ? 'mengaktifkan' : 'menonaktifkan';

        ActivityLog::create([
            'user_id' => $schoolAdmin->id,
            'action_type' => 'school_admin_toggle_teacher_status',
            'description' => "Admin Sekolah \"{$schoolAdmin->full_name}\" {$statusLabel} akun guru \"{$teacher->full_name}\".",
            'subject_type' => User::class,
            'subject_id' => $teacher->id,
        ]);

        return $teacher;
    }

    /**
     * Pastikan guru yang dimanipulasi adalah guru sekolah yang sama dan bukan school admin.
     */
    public function assertOwnedBySchool(User $schoolAdmin, User $teacher): void
    {
        if ($teacher->school_id !== $schoolAdmin->school_id || $teacher->is_school_admin) {
            abort(403, 'Anda tidak berhak mengelola akun guru dari sekolah lain.');
        }
    }
}
