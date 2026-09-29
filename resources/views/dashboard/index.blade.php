@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-midnight fs-3 mb-1">Halo, {{ $user->full_name }}.</h1>
        <p class="text-secondary mb-0">Ringkasan token, URL ujian, dan aktivitas siswa Anda.</p>
    </div>

    {{-- Peringatan bila belum siap --}}
    @if (! $tokenAktif || ! $activeExamUrl)
        <div class="alert alert-warning border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
            <i class="bi bi-exclamation-triangle fs-4 flex-shrink-0"></i>
            <div class="small">
                <strong>Agar siswa bisa mulai ujian, lengkapi dua hal berikut:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @unless ($tokenAktif)
                        <li>Beli token kelas &mdash; <a href="{{ route('plans.index') }}" class="alert-link">Beli Token</a></li>
                    @endunless
                    @unless ($activeExamUrl)
                        <li>Atur dan aktifkan URL ujian &mdash; <a href="{{ route('exam-urls.index') }}" class="alert-link">Daftar URL Ujian</a></li>
                    @endunless
                </ul>
            </div>
        </div>
    @endif

    {{-- Kartu statistik --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-key text-primary"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">TOKEN AKTIF</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $tokenAktif ? '1' : '0' }}</h2>
                    <div class="text-muted mt-1" style="font-size: .72rem;">
                        @if ($tokenAktif)
                            s/d {{ $tokenAktif->token_expired_at?->translatedFormat('d M, H:i') }} WIB
                        @else
                            belum ada token
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-link-45deg text-primary"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">URL UJIAN</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $jumlahUrlUjian }}</h2>
                    <div class="text-muted mt-1" style="font-size: .72rem;">
                        {{ $activeExamUrl ? 'ada yang aktif' : 'belum ada yang aktif' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-people text-primary"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">SESI MASUK</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $summary['masuk'] }}</h2>
                    <div class="text-muted mt-1" style="font-size: .72rem;">
                        {{ $summary['hari_ini'] }} masuk hari ini
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-check-circle text-success"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">SESI SELESAI</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $summary['selesai'] }}</h2>
                    <div class="text-muted mt-1" style="font-size: .72rem;">
                        dari {{ $summary['total'] }} total sesi
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Token aktif --}}
        <div class="col-12 col-xl-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">TOKEN KELAS AKTIF</h6>
                        <a href="{{ route('subscriptions.index') }}" class="small text-decoration-none">Lihat semua</a>
                    </div>

                    @if ($tokenAktif)
                        <div class="border rounded-3 p-3 mb-3" style="background-color: #f0fdf6; border-color: #a7e8c4 !important;">
                            <div class="fw-bold text-dark text-break" style="font-family: 'Courier New', monospace; letter-spacing: 1.5px;">
                                {{ $tokenAktif->token }}
                            </div>
                        </div>
                        <div class="small text-secondary mb-3">
                            {{ $tokenAktif->planOption?->name }} &bull;
                            berlaku hingga {{ $tokenAktif->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB
                        </div>
                        <button type="button" class="btn btn-outline-success rounded-3 w-100"
                                onclick="copyText(@js($tokenAktif->token), this)">
                            <i class="bi bi-clipboard me-1"></i> Salin Token
                        </button>
                    @else
                        <div class="text-center py-4">
                            <i class="bi bi-key text-secondary" style="font-size: 2rem;"></i>
                            <p class="text-secondary small mt-3 mb-3">Belum ada token aktif.</p>
                            <a href="{{ route('plans.index') }}" class="btn btn-primary rounded-3 px-4">
                                <i class="bi bi-cart-plus me-1"></i> Beli Token
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- URL ujian aktif --}}
        <div class="col-12 col-xl-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">URL UJIAN AKTIF</h6>
                        <a href="{{ route('exam-urls.index') }}" class="small text-decoration-none">Kelola URL</a>
                    </div>

                    @if ($activeExamUrl)
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-broadcast text-success fs-4"></i>
                            <div class="overflow-hidden">
                                <div class="fw-bold text-dark">{{ $activeExamUrl->exam_name }}</div>
                                <a href="{{ $activeExamUrl->url }}" target="_blank" rel="noopener noreferrer"
                                   class="text-secondary small text-break">
                                    {{ $activeExamUrl->url }}
                                </a>
                            </div>
                        </div>

                        <div class="alert alert-light border rounded-3 small mt-3 mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Mengganti URL tidak memindahkan siswa yang sedang ujian; mereka harus memasukkan token ulang.
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="bi bi-link-45deg text-secondary" style="font-size: 2rem;"></i>
                            <p class="text-secondary small mt-3 mb-3">
                                Belum ada URL aktif. Siswa belum bisa diarahkan ke ujian.
                            </p>
                            <a href="{{ route('exam-urls.index') }}" class="btn btn-primary rounded-3 px-4">
                                <i class="bi bi-plus me-1"></i> Atur URL Ujian
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sesi terbaru --}}
        <div class="col-12 col-xl-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">SISWA TERBARU</h6>
                        <a href="{{ route('monitoring.index') }}" class="small text-decoration-none">Monitoring</a>
                    </div>

                    @if ($sessions->isEmpty())
                        <p class="text-secondary small text-center py-4 mb-0">Belum ada siswa yang masuk.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                    @foreach ($sessions as $session)
                                        @php
                                            $badge = match ($session->status) {
                                                'selesai' => 'bg-success-subtle text-success',
                                                'kedaluwarsa' => 'bg-danger-subtle text-danger',
                                                default => 'bg-primary-subtle text-primary',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold text-dark small">{{ $session->student_name }}</td>
                                            <td class="text-secondary small">{{ $session->examUrl?->exam_name ?? '-' }}</td>
                                            <td class="text-secondary small text-nowrap">
                                                {{ $session->activated_at?->format('H:i') }} WIB
                                            </td>
                                            <td class="text-end">
                                                <span class="badge rounded-pill {{ $badge }} px-3 py-1">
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
        </div>

        {{-- Aktivitas terbaru --}}
        <div class="col-12 col-xl-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">AKTIVITAS TERBARU</h6>
                        <a href="{{ route('activity-logs.index') }}" class="small text-decoration-none">Lihat semua</a>
                    </div>

                    @if ($activityLogs->isEmpty())
                        <p class="text-secondary small text-center py-4 mb-0">Belum ada aktivitas.</p>
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($activityLogs as $log)
                                <div class="d-flex gap-3">
                                    <i class="bi bi-dot text-primary fs-4 lh-1"></i>
                                    <div>
                                        <div class="small text-dark">{{ $log->description }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            {{ $log->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function copyText(text, btn) {
        if (!text) return;

        const asal = btn.innerHTML;
        const done = () => {
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = asal; }, 1800);
        };

        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(done).catch(() => alert('Gagal menyalin.'));
        } else {
            alert('Browser tidak mendukung penyalinan otomatis.');
        }
    }
</script>
@endpush
