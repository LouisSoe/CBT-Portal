@extends('layouts.auth')

@section('title', 'Masuk Portal Guru')

@section('content')
    {{-- Panel kiri: sambutan --}}
    <div class="col-12 col-lg-6 d-flex flex-column justify-content-between p-4 p-md-5">
        <div>
            <div class="d-flex align-items-center gap-3 mb-5">
                <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold text-white"
                     style="width: 44px; height: 44px; background-color: #255AF5; font-size: 1.25rem;">C</div>
                <div>
                    <div class="fw-bold text-dark lh-sm">CBT Edupongo</div>
                    <div class="text-muted small">Portal Guru</div>
                </div>
            </div>

            <p class="text-uppercase text-muted fw-bold mb-2" style="letter-spacing: 1px; font-size: .75rem;">
                Portal Guru
            </p>
            <h1 class="display-5 fw-bold text-dark mb-3">
                Kelola token,<br>
                <span class="text-primary">atur ujian, pantau siswa.</span>
            </h1>
            <p class="text-secondary fs-5 mb-0" style="max-width: 30rem;">
                Beli token untuk satu kelas, tentukan URL ujian, dan pantau siswa
                yang sudah masuk &mdash; semuanya dari satu tempat.
            </p>
        </div>

        <div class="d-none d-lg-block mt-5">
            <div class="row g-3" style="max-width: 30rem;">
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-ticket-perforated text-primary fs-4"></i>
                        <div class="small text-muted mt-1">Token</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-link-45deg text-primary fs-4"></i>
                        <div class="small text-muted mt-1">URL Ujian</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-activity text-primary fs-4"></i>
                        <div class="small text-muted mt-1">Monitoring</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel kanan: form login --}}
    <div class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
        <div class="card border-0 shadow-lg rounded-4 w-100 p-4 p-md-5" style="max-width: 480px;">
            <h3 class="fw-bold mb-1 text-dark">Selamat datang kembali</h3>
            <p class="text-secondary mb-4">Masuk untuk mengelola ujian dan token kelas Anda.</p>

            @if (session('success'))
                <div class="alert alert-success rounded-3 border-0 small">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger rounded-3 border-0 small">
                    <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf

                <div class="mb-4">
                    <label for="username" class="form-label text-secondary fw-semibold small">Username</label>
                    <input type="text"
                           class="form-control form-control-lg rounded-3 @error('username') is-invalid @enderror"
                           id="username"
                           name="username"
                           value="{{ old('username') }}"
                           placeholder="Masukkan username"
                           autocomplete="username"
                           autofocus
                           required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label text-secondary fw-semibold small">Password</label>
                    <input type="password"
                           class="form-control form-control-lg rounded-3 @error('password') is-invalid @enderror"
                           id="password"
                           name="password"
                           placeholder="Masukkan password"
                           autocomplete="current-password"
                           required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-semibold py-3">
                    Masuk
                </button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">
                Belum punya akun guru?
                <a href="{{ route('register') }}" class="fw-semibold text-decoration-none ms-1">
                    Daftar di sini
                </a>
            </p>
        </div>
    </div>
@endsection
