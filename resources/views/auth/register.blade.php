@extends('layouts.auth')

@section('title', 'Daftar Akun Guru')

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
                Registrasi Guru
            </p>
            <h1 class="display-5 fw-bold text-dark mb-3">
                Mulai mandiri,<br>
                <span class="text-primary">kelola ujian dengan mudah.</span>
            </h1>
            <p class="text-secondary fs-5 mb-0" style="max-width: 30rem;">
                Daftarkan akun guru Anda sekarang untuk mendapatkan akses pembuatan link ujian,
                pembelian token kelas, dan pemantauan aktivitas siswa secara real-time.
            </p>
        </div>

        <div class="d-none d-lg-block mt-5">
            <div class="row g-3" style="max-width: 30rem;">
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-person-check text-primary fs-4"></i>
                        <div class="small text-muted mt-1">Langsung Aktif</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-shield-check text-primary fs-4"></i>
                        <div class="small text-muted mt-1">Aman & Terpercaya</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white border rounded-4 p-3 text-center shadow-sm-custom">
                        <i class="bi bi-lightning text-primary fs-4"></i>
                        <div class="small text-muted mt-1">Siap Ujian</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel kanan: form registrasi --}}
    <div class="col-12 col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
        <div class="card border-0 shadow-lg rounded-4 w-100 p-4 p-md-5 my-auto" style="max-width: 520px;">
            <h3 class="fw-bold mb-1 text-dark">Buat Akun Guru</h3>
            <p class="text-secondary mb-4 small">Lengkapi formulir berikut untuk mendaftar akun guru baru.</p>

            @if (!empty($activeCampaign))
                <div class="alert alert-warning border-0 rounded-4 p-3 shadow-sm-custom d-flex gap-3 mb-4" style="background: linear-gradient(135deg, #fff9e6 0%, #fff3cd 100%); border-left: 4px solid #ffc107 !important;">
                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                        <i class="bi bi-gift-fill fs-5"></i>
                    </div>
                    <div class="small">
                        <strong class="text-dark d-block mb-1">{{ $activeCampaign->name }}</strong>
                        <div class="text-secondary mb-1">
                            {{ $activeCampaign->banner_message ?: "Daftar sekarang dan dapatkan 1 Token Ujian Gratis (Durasi {$activeCampaign->duration_hours} Jam, Maks. {$activeCampaign->max_students} Siswa)!" }}
                        </div>
                        @if ($activeCampaign->ends_at)
                            <div class="text-danger fw-semibold" style="font-size: .75rem;">
                                <i class="bi bi-clock-history me-1"></i>Berakhir pada {{ $activeCampaign->ends_at->translatedFormat('d F Y, H:i') }} WIB
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger rounded-3 border-0 small mb-4">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <span>Terdapat kesalahan pada isian form:</span>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.attempt') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="full_name" class="form-label text-secondary fw-semibold small">Nama Lengkap</label>
                    <input type="text"
                           class="form-control rounded-3 @error('full_name') is-invalid @enderror"
                           id="full_name"
                           name="full_name"
                           value="{{ old('full_name') }}"
                           placeholder="Contoh: Budi Santoso, S.Pd."
                           autocomplete="name"
                           autofocus
                           required>
                    @error('full_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label text-secondary fw-semibold small">Username</label>
                    <input type="text"
                           class="form-control rounded-3 @error('username') is-invalid @enderror"
                           id="username"
                           name="username"
                           value="{{ old('username') }}"
                           placeholder="Contoh: budi.santoso"
                           autocomplete="username"
                           required>
                    <div class="form-text" style="font-size: .75rem;">Hanya huruf, angka, strip (-), dan garis bawah (_).</div>
                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label text-secondary fw-semibold small">Email</label>
                        <input type="email"
                               class="form-control rounded-3 @error('email') is-invalid @enderror"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="nama@sekolah.sch.id"
                               autocomplete="email"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="phone" class="form-label text-secondary fw-semibold small">Nomor HP / WhatsApp</label>
                        <input type="text"
                               class="form-control rounded-3 @error('phone') is-invalid @enderror"
                               id="phone"
                               name="phone"
                               value="{{ old('phone') }}"
                               placeholder="08123456789"
                               autocomplete="tel"
                               required>
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label text-secondary fw-semibold small">Password</label>
                        <input type="password"
                               class="form-control rounded-3 @error('password') is-invalid @enderror"
                               id="password"
                               name="password"
                               placeholder="Minimal 8 karakter"
                               autocomplete="new-password"
                               required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label text-secondary fw-semibold small">Ulangi Password</label>
                        <input type="password"
                               class="form-control rounded-3"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="Ketik ulang password"
                               autocomplete="new-password"
                               required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-semibold py-2">
                    Daftar Sekarang
                </button>
            </form>

            <div class="text-center mt-4 pt-2 border-top">
                <span class="text-muted small">Sudah punya akun guru?</span>
                <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none ms-1">
                    Masuk di sini
                </a>
            </div>
        </div>
    </div>
@endsection
