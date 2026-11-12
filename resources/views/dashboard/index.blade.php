@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-dark fs-3 mb-1">Halo, {{ $user->full_name }}.</h1>
        <p class="text-secondary mb-0">Ruang kendali ujian hari ini.</p>
    </div>

    {{-- Peringatan bila belum siap --}}
    @if (! $tokenAktif || ! $activeExamUrl)
        <div class="alert alert-secondary border bg-white rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
            <i class="bi bi-info-circle fs-5 flex-shrink-0 text-dark"></i>
            <div class="small">
                <strong>Agar siswa bisa mulai ujian, lengkapi dua hal berikut:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @unless ($tokenAktif)
                        <li>Beli token kelas &mdash; <a href="{{ route('plans.index') }}" class="alert-link text-dark fw-semibold">Beli Token</a></li>
                    @endunless
                    @unless ($activeExamUrl)
                        <li>Atur dan aktifkan URL ujian &mdash; <a href="{{ route('exam-urls.index') }}" class="alert-link text-dark fw-semibold">Daftar URL Ujian</a></li>
                    @endunless
                </ul>
            </div>
        </div>
    @endif

    {{-- KARTU KENDALI UTAMA UJIAN (1 FOKUS TUNGGAL) --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="row g-4 align-items-center">
                {{-- Bagian Kiri: Token Kelas --}}
                <div class="col-12 col-lg-6 border-end-lg pe-lg-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-secondary small fw-bold" style="letter-spacing: .5px;">TOKEN AKTIF</span>
                        @if ($tokenAktif && $tokenAktif->isTrial())
                            <span class="badge bg-light text-dark border">Trial Gratis</span>
                        @endif
                    </div>

                    @if ($tokenAktif)
                        <div class="token-display-box my-3">
                            {{ $tokenAktif->token }}
                        </div>

                        <div class="small text-secondary mb-3">
                            <strong>{{ $tokenAktif->planOption?->name }}</strong> &bull;
                            {{ $tokenAktif->quotaLabel() }} &bull;
                            @if ($tokenAktif->token_expired_at)
                                Berlaku s/d {{ $tokenAktif->token_expired_at->translatedFormat('d M, H:i') }} WIB
                            @else
                                <span class="text-dark fw-semibold">Belum Dijadwalkan (Durasi {{ $tokenAktif->planOption?->duration_hours ?? 2 }} Jam)</span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary rounded-3 px-4 py-2"
                                    onclick="copyText(@js($tokenAktif->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Token Kelas
                            </button>

                            @if (! $tokenAktif->scheduled_start_at)
                                <form method="POST" action="{{ route('subscriptions.update-schedule', $tokenAktif) }}" class="d-inline"
                                      onsubmit="return confirm('Mulai ujian sekarang? Token akan aktif selama {{ $tokenAktif->planOption?->duration_hours ?? 2 }} jam ke depan.')">
                                    @csrf
                                    <input type="hidden" name="start_now" value="1">
                                    <button type="submit" class="btn btn-outline-secondary rounded-3 px-3 py-2">
                                        <i class="bi bi-play-circle me-1"></i> Mulai Sekarang ({{ $tokenAktif->planOption?->duration_hours ?? 2 }} Jam)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        <div class="p-4 rounded-3 bg-light border text-center my-3">
                            <p class="text-secondary small mb-3">Belum ada token kelas aktif untuk siswa.</p>
                            <a href="{{ route('plans.index') }}" class="btn btn-primary rounded-3 px-4">
                                <i class="bi bi-cart-plus me-1"></i> Beli Token Kelas
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Bagian Kanan: Tautan Soal (URL Ujian) --}}
                <div class="col-12 col-lg-6 ps-lg-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-secondary small fw-bold" style="letter-spacing: .5px;">URL UJIAN AKTIF</span>
                        <a href="{{ route('exam-urls.index') }}" class="small text-secondary text-decoration-none">Kelola</a>
                    </div>

                    @if ($activeExamUrl)
                        <div class="p-3 rounded-3 bg-light border my-3">
                            <div class="fw-bold text-dark fs-6">{{ $activeExamUrl->exam_name }}</div>
                            <div class="text-muted small text-truncate mt-1">
                                <i class="bi bi-link-45deg me-1"></i>{{ $activeExamUrl->url }}
                            </div>
                        </div>

                        <p class="text-secondary small mb-3">
                            Siswa yang memasukkan token kelas di atas akan otomatis diarahkan ke soal ini.
                        </p>

                        <a href="{{ route('exam-urls.index') }}" class="btn btn-outline-secondary rounded-3 px-4 py-2">
                            <i class="bi bi-arrow-repeat me-1"></i> Ganti Tautan Soal
                        </a>
                    @else
                        <div class="p-4 rounded-3 bg-light border text-center my-3">
                            <p class="text-secondary small mb-3">Belum ada tautan soal (Google Forms/Quizizz) yang aktif.</p>
                            <a href="{{ route('exam-urls.index') }}" class="btn btn-primary rounded-3 px-4">
                                <i class="bi bi-plus me-1"></i> Atur Tautan Soal
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Presensi Siswa Masuk Hari Ini --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6">Siswa Masuk Hari Ini</h5>
                    <span class="text-muted small">
                        {{ $summary['hari_ini'] ?? 0 }} siswa masuk &bull; {{ $summary['selesai'] ?? 0 }} selesai
                    </span>
                </div>
                <a href="{{ route('monitoring.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
                    Buka Ruang Monitoring <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            @if ($sessions->isEmpty())
                <div class="text-center py-4 text-secondary">
                    <p class="small mb-0">Belum ada siswa yang masuk ke ujian hari ini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width: 600px;">
                        <thead>
                            <tr class="text-secondary small">
                                <th class="border-0" style="min-width: 180px;">NAMA SISWA</th>
                                <th class="border-0" style="min-width: 200px;">UJIAN</th>
                                <th class="border-0" style="min-width: 120px;">WAKTU MASUK</th>
                                <th class="border-0 text-end" style="min-width: 100px;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $session->student_name }}</td>
                                    <td class="text-secondary small">{{ $session->examUrl?->exam_name ?? '-' }}</td>
                                    <td class="text-secondary small">{{ $session->activated_at?->format('H:i') }} WIB</td>
                                    <td class="text-end">
                                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                            {{ ucfirst($session->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
