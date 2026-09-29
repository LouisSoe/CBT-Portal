<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Autentikasi guru memakai session guard.
     *
     * Pesan error sengaja disamakan untuk username tidak ditemukan maupun
     * password salah, agar tidak membocorkan keberadaan akun.
     *
     * @param  array{username: string, password: string}  $credentials
     */
    public function login(array $credentials): User
    {
        $user = User::query()->where('username', $credentials['username'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'username' => 'Akun ini tidak aktif. Hubungi administrator.',
            ]);
        }

        Auth::login($user);
        session()->regenerate();

        return $user;
    }

    /**
     * Keluar dan hancurkan sesi.
     */
    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
