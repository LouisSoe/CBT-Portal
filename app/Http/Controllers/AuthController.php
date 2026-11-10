<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly RegistrationService $registrationService,
    ) {}

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = $this->registrationService->register($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('success', 'Pendaftaran berhasil. Selamat datang di Portal Guru!');
    }

    public function showLogin(): View|RedirectResponse
    {
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            if ($user->isSchoolAdmin()) {
                return redirect()->route('school.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $this->authService->login($request->validated());

        $user = auth()->user();
        $targetRoute = $user?->isAdmin()
            ? route('admin.dashboard')
            : ($user?->isSchoolAdmin() ? route('school.dashboard') : route('dashboard'));

        return redirect()
            ->intended($targetRoute)
            ->with('success', 'Login berhasil. Selamat datang!');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar.');
    }
}
