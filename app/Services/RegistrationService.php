<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * Daftarkan guru baru secara mandiri.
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

            return $user;
        });
    }
}
