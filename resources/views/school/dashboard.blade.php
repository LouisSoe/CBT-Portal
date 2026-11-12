@extends('layouts.app')

@section('title', 'Dashboard Sekolah - ' . ($school->name ?? 'Sekolah'))

@section('content')
    {{-- Banner Selamat Datang --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4 overflow-hidden">
        <div class="card-body p-4 p-md-5 position-relative" style="background: linear-gradient(135deg, #0B1437 0%, #1B2559 100%);">
            <div class="row align-items-center text-white">
                <div class="col-12 col-lg-8">
                    <span class="badge bg-primary px-3 py-1.5 rounded-pill mb-2 fw-semibold">
                        <i class="bi bi-building me-1"></i> NPSN: {{ $school->npsn ?? '-' }} &middot; {{ $school->city ?? 'Indonesia' }}
                    </span>
                    <h1 class="fw-bold fs-2 mb-2">{{ $school->name ?? 'Portal Sekolah' }}</h1>
                    <p class="text-white-50 mb-4 mb-lg-0" style="max-width: 600px;">
                        Kelola guru pengawas, bank URL ujian terpusat, pengadaan token kelas, dan pantau aktivitas sesi siswa secara real-time.
                    </p>
                </div>
                <div class="col-12 col-lg-4 text-lg-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                        <a href="{{ route('school.subscriptions.plans') }}" class="btn btn-warning rounded-3 px-3 py-2 fw-semibold text-dark">
                            <i class="bi bi-cart-plus me-1"></i> Beli Token
                        </a>
                        <a href="{{ route('school.teachers.create') }}" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold">
                            <i class="bi bi-person-plus me-1"></i> Tambah Guru
                        </a>
                        <a href="{{ route('school.exam-urls.create') }}" class="btn btn-outline-light rounded-3 px-3 py-2 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Soal Ujian
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu Statistik --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">TOTAL GURU</span>
                        <div class="rounded-3 p-2 bg-primary-subtle text-primary">
                            <i class="bi bi-people fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-midnight mb-1">{{ $stats['total_guru'] }}</h3>
                    <div class="small text-success">
                        <i class="bi bi-check-circle me-1"></i> {{ $stats['guru_aktif'] }} guru aktif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">TOKEN GURU</span>
                        <div class="rounded-3 p-2 bg-info-subtle text-info">
                            <i class="bi bi-ticket-perforated fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-midnight mb-1">{{ $stats['total_token'] }}</h3>
                    <div class="small text-muted">
                        {{ $stats['token_assigned'] }} token diassign ke guru
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">BANK URL UJIAN</span>
                        <div class="rounded-3 p-2 bg-success-subtle text-success">
                            <i class="bi bi-link-45deg fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-midnight mb-1">{{ $stats['total_exam_urls'] }}</h3>
                    <div class="small text-muted">
                        Tautan soal tersimpan
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">SESI SISWA HARI INI</span>
                        <div class="rounded-3 p-2 bg-warning-subtle text-warning">
                            <i class="bi bi-person-check fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-midnight mb-1">{{ $stats['sesi_hari_ini'] }}</h3>
                    <div class="small text-muted">
                        Total siswa aktivasi token
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Konten: Token Terkini & Guru Terdaftar --}}
    <div class="row g-4">
        {{-- Token Sekolah Terkini --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-midnight mb-0">Token Guru Terkini</h5>
                    <a href="{{ route('school.subscriptions.index') }}" class="small text-decoration-none fw-semibold">Kelola Token &rarr;</a>
                </div>
                <div class="card-body p-0">
                    @if ($recentTokens->isEmpty())
                        <div class="text-center py-4 text-muted small">
                            Belum ada token yang dibeli.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle table-hover mb-0" style="min-width: 580px;">
                                <thead class="bg-light">
                                    <tr class="text-secondary small">
                                        <th class="ps-4 py-2.5" style="min-width: 150px;">TOKEN</th>
                                        <th class="py-2.5" style="min-width: 160px;">GURU PENERIMA</th>
                                        <th class="py-2.5" style="min-width: 150px;">SOAL TERTAUT</th>
                                        <th class="pe-4 py-2.5 text-center" style="min-width: 110px;">STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentTokens as $t)
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <code class="fw-semibold text-dark">{{ $t->token ?? 'Menunggu Bayar' }}</code>
                                                <div class="small text-muted">{{ $t->planOption?->name ?? '-' }}</div>
                                            </td>
                                            <td class="py-3 small">
                                                {{ $t->assignedTo?->full_name ?? '— Belum diassign —' }}
                                            </td>
                                            <td class="py-3 small">
                                                {{ $t->examUrl?->exam_name ?? 'Ujian Aktif Guru' }}
                                            </td>
                                            <td class="pe-4 py-3 text-center">
                                                @if ($t->status === 'paid' && $t->isTokenUsable())
                                                    <span class="badge bg-success-subtle text-success px-2 py-1 rounded-pill small">Aktif</span>
                                                @elseif ($t->status === 'paid')
                                                    <span class="badge bg-warning-subtle text-warning px-2 py-1 rounded-pill small">Kedaluwarsa</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1 rounded-pill small">{{ ucfirst($t->status) }}</span>
                                                @endif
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

        {{-- Guru Terdaftar Baru-baru ini --}}
        <div class="col-12 col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-midnight mb-0">Guru Sekolah</h5>
                    <a href="{{ route('school.teachers.index') }}" class="small text-decoration-none fw-semibold">Kelola &rarr;</a>
                </div>
                <div class="card-body p-4 pt-2">
                    @if ($recentTeachers->isEmpty())
                        <div class="text-center py-4 text-muted small">
                            Belum ada guru yang didaftarkan.
                        </div>
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($recentTeachers as $t)
                                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width: 38px; height: 38px; background-color: #255AF5; font-size: .85rem;">
                                            {{ strtoupper(substr($t->full_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-dark small">{{ $t->full_name }}</div>
                                            <div class="text-muted" style="font-size: .75rem;">@<span>{{ $t->username }}</span></div>
                                        </div>
                                    </div>
                                    <div>
                                        @if ($t->status === 'active')
                                            <span class="badge bg-success-subtle text-success small px-2 py-1 rounded-pill">Aktif</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary small px-2 py-1 rounded-pill">Nonaktif</span>
                                        @endif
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

