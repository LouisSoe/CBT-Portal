@extends('layouts.app')

@section('title', 'Monitoring Ujian')

@php
    $statusMeta = [
        'masuk' => ['label' => 'Masuk', 'badge' => 'bg-primary-subtle text-primary', 'icon' => 'bi-box-arrow-in-right'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-clock-history'],
        'diblokir' => ['label' => 'Diblokir', 'badge' => 'bg-danger text-white', 'icon' => 'bi-shield-slash-fill'],
    ];
@endphp

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Monitoring Ujian</h1>
            <p class="text-secondary mb-0">Pantau siswa yang masuk ujian, kelola token pengawas, dan tangani pelanggaran secara real-time.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <span class="badge rounded-pill bg-light text-secondary fw-medium px-3 py-2" id="refreshInfo">
                <i class="bi bi-arrow-repeat me-1"></i>Terhubung
            </span>

            <form method="POST" action="{{ route('monitoring.end-all') }}"
                  onsubmit="return confirm('Akhiri SEMUA sesi siswa yang masih berjalan?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger rounded-3 px-3 py-2 fw-semibold">
                    <i class="bi bi-stop-circle me-1"></i> Akhiri Semua
                </button>
            </form>
        </div>
    </div>

    {{--
        Kejujuran status: URL ujian bisa berupa Google Form/Kahoot/Quizizz yang
        tidak dapat memanggil API kita, jadi tidak ada data kehadiran real-time.
    --}}
    <div class="alert alert-secondary border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0 text-primary"></i>
        <div class="small">
            <strong>Status di sini mencatat aktivitas masuk, bukan kehadiran langsung.</strong>
            Karena URL ujian dapat menunjuk ke layanan pihak ketiga (Google Form, Kahoot, Quizizz),
            sistem tidak menerima sinyal berkala. Status hanya: <em>Masuk</em> (sudah pakai token),
            <em>Selesai</em> (ditandai selesai atau diakhiri), dan <em>Kedaluwarsa</em> (token habis).
        </div>
    </div>

    @if ($activeSubscription)
        {{-- BANNER TOKEN AKTIF, SISA WAKTU & TAMBAH KUOTA --}}
        <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 p-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="bi bi-key-fill fs-4"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-light text-dark border">TOKEN UJIAN AKTIF</span>
                                <span class="font-monospace fw-bold text-dark fs-5">{{ $activeSubscription->token }}</span>
                                <button type="button" class="btn btn-sm btn-link p-0 text-secondary" onclick="copyText(@js($activeSubscription->token), this)" title="Salin Token">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                            <div class="small text-secondary">
                                Kuota: <strong class="text-dark">{{ $activeSubscription->quotaLabel() }}</strong>
                                &bull; Berakhir: <strong class="text-dark">{{ $activeSubscription->token_expired_at?->translatedFormat('d M Y, H:i') ?? 'Belum Diatur' }} WIB</strong>
                                @if ($activeSubscription->emergency_extensions_used >= 1)
                                    &bull; <span class="text-muted"><i class="bi bi-check-circle me-1"></i>Darurat 5m Terpakai</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($activeSubscription->canExtendEmergency())
                            <form method="POST" action="{{ route('subscriptions.extend-emergency', $activeSubscription) }}" class="d-inline"
                                  onsubmit="return confirm('Perpanjang waktu ujian sebesar +5 MENIT gratis secara darurat? (Maksimal 1x pemakaian)')">
                                @csrf
                                <button type="submit" class="btn btn-warning rounded-3 px-3 fw-semibold text-dark shadow-sm">
                                    <i class="bi bi-stopwatch me-1"></i> +5 Mnt Darurat (Gratis)
                                </button>
                            </form>
                        @endif
                        <button type="button" class="btn btn-outline-success rounded-3 px-3"
                                onclick="openAddonModal(@js($activeSubscription->id), @js($activeSubscription->token), @js($activeSubscription->maxStudents() ?? 'Unlimited'), @js($activeSubscription->quotaLabel()))">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Kuota / Waktu
                        </button>
                        <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary rounded-3 px-3">
                            <i class="bi bi-gear me-1"></i> Kelola Token
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- QUICK PROCTOR TOKENS (Token Pelanggaran & Token Keluar) --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                {{-- Token Buka Kunci (Violation Token) --}}
                <div class="col-12 col-lg-6 border-end-lg pe-lg-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="badge bg-light text-dark border">
                            TOKEN PELANGGARAN
                        </span>
                        <span class="badge bg-light text-secondary border small">Rotasi 5 Menit</span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1 fs-6">
                        Token Buka Kunci Siswa <span class="text-secondary fw-normal">(&bull; Violation Token &bull;)</span>
                    </h5>
                    <p class="text-secondary small mb-3">
                        Gunakan kode 6 digit ini jika layar siswa terkunci karena keluar dari aplikasi saat ujian.
                    </p>

                    <div class="token-proctor-box mb-3 text-center" id="violationTokenCard">
                        @if ($activeViolationToken && ! $activeViolationToken->isExpired())
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" id="violationActiveBox">
                                <div class="text-start">
                                    <div class="text-muted small" style="letter-spacing: .5px;">KODE BUKA KUNCI:</div>
                                    <div class="fw-bold text-dark font-monospace fs-3" id="violationTokenDisplay">
                                       {{ $activeViolationToken->token }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1 mb-1 d-inline-block" id="violationTimerBadge">
                                        <i class="bi bi-clock me-1"></i>
                                        <span id="violationTimer">05:00</span>
                                    </span>
                                    <div class="text-muted small" id="violationUsageDisplay">
                                        Dipakai {{ $activeViolationToken->usage_count }} kali
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="py-2 text-muted" id="violationEmptyBox">
                                <span class="small" id="violationEmptyText">Belum ada kode buka kunci aktif.</span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-outline-secondary rounded-3 px-3 flex-grow-1 {{ ($activeViolationToken && ! $activeViolationToken->isExpired()) ? '' : 'd-none' }}" id="btnCopyViolation"
                                onclick="copyText(document.getElementById('violationTokenDisplay')?.textContent?.trim() || '', this)">
                            <i class="bi bi-clipboard me-1"></i> Salin Kode
                        </button>
                        <form method="POST" action="{{ route('monitoring.generate-violation') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $selectedExamUrlId }}">
                            <button type="submit" class="btn btn-primary rounded-3 px-3 w-100 fw-semibold" id="btnGenerateViolation">
                                <i class="bi bi-arrow-repeat me-1"></i> <span id="btnGenerateViolationText">{{ ($activeViolationToken && ! $activeViolationToken->isExpired()) ? 'Perbarui Kode Sekarang' : 'Buat Kode Pelanggaran' }}</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Token Selesai Ujian (Exit Token) --}}
                <div class="col-12 col-lg-6 ps-lg-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="badge bg-light text-dark border">
                            TOKEN KELUAR
                        </span>
                        <span class="badge bg-light text-secondary border small">Izin Keluar Aplikasi</span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1 fs-6">
                        Token Selesai Ujian <span class="text-secondary fw-normal">(&bull; Exit Token &bull;)</span>
                    </h5>
                    <p class="text-secondary small mb-3">
                        Gunakan kode 6 digit ini untuk siswa yang telah selesai mengerjakan soal agar dapat menutup aplikasi.
                    </p>

                    <div class="token-proctor-box mb-3 text-center">
                        @if ($activeExitToken)
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="text-start">
                                    <div class="text-muted small" style="letter-spacing: .5px;">KODE SELESAI AKTIF:</div>
                                    <div class="fw-bold text-dark font-monospace fs-3" id="exitTokenDisplay">
                                        {{ $activeExitToken->token }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1 mb-1 d-inline-block">
                                        <i class="bi bi-check2 me-1"></i> Aktif
                                    </span>
                                    <div class="text-muted small">
                                        Dipakai {{ $activeExitToken->usage_count }} kali
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="py-2 text-muted">
                                <span class="small">Belum ada token keluar aktif.</span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        @if ($activeExitToken)
                            <button type="button" class="btn btn-outline-secondary rounded-3 px-3 flex-grow-1" id="btnCopyExit"
                                    onclick="copyText(@js($activeExitToken->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Kode
                            </button>
                        @endif
                        <form method="POST" action="{{ route('monitoring.generate-exit') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $selectedExamUrlId }}">
                            <button type="submit" class="btn btn-outline-secondary rounded-3 px-3 w-100 fw-semibold">
                                <i class="bi bi-arrow-repeat me-1"></i> {{ $activeExitToken ? 'Buat Kode Baru' : 'Buat Kode Selesai Ujian' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Pemantauan Siswa (Fokus Utama Halaman) --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            {{-- Ringkasan Sesi Netral & Kompak --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 bg-light rounded-3 border mb-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small text-secondary fw-bold">RINGKASAN SESI:</span>
                    <span class="badge bg-white text-dark border">
                        <span data-summary="masuk">{{ $summary['masuk'] ?? 0 }}</span> Masuk
                    </span>
                    <span class="badge bg-white text-dark border">
                        <span data-summary="selesai">{{ $summary['selesai'] ?? 0 }}</span> Selesai
                    </span>
                    <span class="badge bg-white text-dark border">
                        <span data-summary="diblokir">{{ $summary['diblokir'] ?? 0 }}</span> DIBLOKIR
                    </span>
                    <span class="badge bg-white text-dark border">
                        <span data-summary="kedaluwarsa">{{ $summary['kedaluwarsa'] ?? 0 }}</span> Kedaluwarsa
                    </span>
                    <span class="badge bg-white text-secondary border">
                        <span data-summary="hari_ini">{{ $summary['hari_ini'] ?? 0 }}</span> Masuk Hari Ini
                    </span>
                </div>

                <form method="GET" action="{{ route('monitoring.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <select name="status" class="form-select form-select-sm rounded-3" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statusMeta as $value => $meta)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>

                    <select name="exam_url_id" class="form-select form-select-sm rounded-3" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Semua Ujian</option>
                        @foreach ($examUrls as $examUrl)
                            <option value="{{ $examUrl->id }}" @selected(($filter['exam_url_id'] ?? null) === $examUrl->id)>
                                {{ $examUrl->exam_name }}
                            </option>
                        @endforeach
                    </select>

                    @if (($filter['status'] ?? null) || ($filter['exam_url_id'] ?? null))
                        <a href="{{ route('monitoring.index') }}" class="btn btn-sm btn-light border rounded-3" title="Reset filter">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    @endif
                </form>
            </div>
            <div id="sessionsEmpty" class="text-center py-5 {{ $sessions->isEmpty() ? '' : 'd-none' }}">
                <i class="bi bi-people text-secondary" style="font-size: 2.5rem;"></i>
                <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada siswa yang masuk</h6>
                <p class="text-secondary small mb-0">
                    Sesi akan muncul di sini setelah siswa memasukkan token di aplikasi.
                </p>
            </div>

            <div class="table-responsive {{ $sessions->isEmpty() ? 'd-none' : '' }}" id="sessionsTableWrap">
                <table class="table align-middle mb-0" style="min-width: 860px;">
                    <thead>
                        <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                            <th class="fw-semibold border-0" style="min-width: 180px;">NAMA SISWA</th>
                            <th class="fw-semibold border-0" style="min-width: 180px;">UJIAN</th>
                            <th class="fw-semibold border-0 text-center" style="min-width: 120px;">MASUK</th>
                            <th class="fw-semibold border-0 text-center" style="min-width: 90px;">DURASI</th>
                            <th class="fw-semibold border-0 text-center" style="min-width: 120px;">PELANGGARAN</th>
                            <th class="fw-semibold border-0 text-center" style="min-width: 100px;">STATUS</th>
                            <th class="fw-semibold border-0 text-end" style="min-width: 140px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="sessionsBody">
                        @foreach ($sessions as $session)
                            @php
                                $badgeMeta = $session->statusBadge();
                                $maxViolations = $session->examUrl?->max_violations;
                            @endphp
                            <tr data-session-row="{{ $session->id }}" class="{{ $session->isBlocked() ? 'table-danger-subtle' : '' }}">
                                <td>
                                    <div class="fw-semibold text-dark">{{ $session->student_name }}</div>
                                    <div class="text-muted" style="font-size: .7rem;">
                                        {{ $session->subscription?->planOption?->name ?? '-' }}
                                    </div>
                                </td>
                                <td class="small text-secondary">{{ $session->examUrl?->exam_name ?? '-' }}</td>
                                <td class="text-center small text-secondary">
                                    {{ $session->activated_at?->translatedFormat('d M, H:i') ?? '-' }}
                                </td>
                                <td class="text-center small text-secondary" data-duration>
                                    {{ $session->durationInSeconds() === null ? '-' : sprintf('%d mnt %02d dtk', intdiv($session->durationInSeconds(), 60), $session->durationInSeconds() % 60) }}
                                </td>
                                <td class="text-center small" data-violations>
                                    @if ($session->isBlocked())
                                        <span class="badge bg-danger text-white rounded-pill px-2 py-1" title="{{ $session->block_reason }}">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $session->violation_count }} / {{ $maxViolations ?? '-' }}
                                        </span>
                                    @elseif ($session->violation_count > 0)
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
                                            {{ $session->violation_count }} / {{ $maxViolations ?? '3' }}
                                        </span>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td class="text-center" data-status>
                                    <span class="badge rounded-pill {{ $badgeMeta['badge'] }} px-3 py-2">
                                        <i class="bi {{ $badgeMeta['icon'] }} me-1"></i>{{ $badgeMeta['label'] }}
                                    </span>
                                </td>
                                <td class="text-end" data-action>
                                    @if ($session->isBlocked())
                                        <form method="POST" action="{{ route('monitoring.unblock', $session) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Buka blokir siswa {{ $session->student_name }} agar dapat melanjutkan ujian?');">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-success rounded-3 px-3 py-1.5 d-inline-flex align-items-center gap-1 fw-semibold"
                                                    title="Buka blokir siswa">
                                                <i class="bi bi-unlock-fill me-1"></i> Buka Blokir (Unblock)
                                            </button>
                                        </form>
                                    @elseif ($session->status === 'masuk')
                                        <form method="POST" action="{{ route('monitoring.end-session', $session) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Akhiri sesi {{ $session->student_name }}?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                                                Akhiri
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Kuota & Durasi (Addon) --}}
    <div class="modal fade" id="addonModal" tabindex="-1" aria-labelledby="addonModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="addonForm" method="POST" action="">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold text-dark" id="addonModalLabel">Tambah Kuota / Waktu Token</h5>
                            <p class="text-secondary small mb-0">Kode token siswa tidak berubah saat diperpanjang atau ditambah kuota.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-secondary small d-block">TOKEN AKTIF</span>
                                    <strong class="font-monospace fs-5 text-dark" id="addonModalTokenDisplay">-</strong>
                                </div>
                                <div class="text-end">
                                    <span class="text-secondary small d-block">KUOTA SAAT INI</span>
                                    <span class="badge bg-white text-dark border" id="addonModalQuotaDisplay">-</span>
                                </div>
                            </div>
                        </div>

                        {{-- Nav pills pilihan kategori addon --}}
                        <ul class="nav nav-pills nav-fill mb-3 p-1 bg-light rounded-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active rounded-2 py-2 fw-semibold" id="tab-duration" data-bs-toggle="pill" data-bs-target="#panel-duration" type="button" role="tab" onclick="selectAddonType('extra_duration')">
                                    <i class="bi bi-clock-history me-1"></i> Tambah Durasi
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-2 py-2 fw-semibold" id="tab-quota" data-bs-toggle="pill" data-bs-target="#panel-quota" type="button" role="tab" onclick="selectAddonType('extra_students')">
                                    <i class="bi bi-people me-1"></i> Tambah Kuota Siswa
                                </button>
                            </li>
                        </ul>

                        <input type="hidden" name="type" id="addonTypeInput" value="extra_duration">

                        <div class="tab-content">
                            {{-- Panel Tambah Durasi --}}
                            <div class="tab-pane fade show active" id="panel-duration" role="tabpanel">
                                <label class="form-label small fw-semibold text-secondary mb-2">Pilih Tambahan Waktu Ujian:</label>
                                <div class="d-flex flex-column gap-2">
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="30" class="form-check-input mt-0" checked>
                                            <div>
                                                <strong class="text-dark d-block">+30 Menit</strong>
                                                <span class="text-secondary small">Cocok untuk tambahan waktu darurat di kelas</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 3.000</span>
                                    </label>
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="60" class="form-check-input mt-0">
                                            <div>
                                                <strong class="text-dark d-block">+1 Jam (60 Menit)</strong>
                                                <span class="text-secondary small">Cukup untuk 1 sesi ujian tambahan</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 5.000</span>
                                    </label>
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="120" class="form-check-input mt-0">
                                            <div>
                                                <strong class="text-dark d-block">+2 Jam (120 Menit)</strong>
                                                <span class="text-secondary small">Perpanjangan hingga akhir hari sekolah</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 8.000</span>
                                    </label>
                                </div>
                            </div>

                            {{-- Panel Tambah Kuota Siswa --}}
                            <div class="tab-pane fade" id="panel-quota" role="tabpanel">
                                <label class="form-label small fw-semibold text-secondary mb-2">Pilih Kapasitas Tambahan Siswa:</label>
                                <div class="d-flex flex-column gap-2">
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="10" class="form-check-input mt-0" disabled>
                                            <div>
                                                <strong class="text-dark d-block">+10 Siswa</strong>
                                                <span class="text-secondary small">Untuk siswa susulan atau kelas tambahan kecil</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">Rp 5.000</span>
                                    </label>
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="25" class="form-check-input mt-0" disabled>
                                            <div>
                                                <strong class="text-dark d-block">+25 Siswa</strong>
                                                <span class="text-secondary small">Muat hingga 1 rombel tambahan</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">Rp 10.000</span>
                                    </label>
                                    <label class="p-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="option_value" value="0" class="form-check-input mt-0" disabled>
                                            <div>
                                                <strong class="text-dark d-block">Upgrade ke Tanpa Batas (Unlimited)</strong>
                                                <span class="text-secondary small">Bebas seluruh siswa masuk tanpa batas kuota</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1">Rp 20.000</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 rounded-3 mt-3 mb-0 d-flex gap-2 align-items-center small">
                            <i class="bi bi-shield-check fs-5 text-primary flex-shrink-0"></i>
                            <div>Perubahan langsung aktif dan siswa yang sedang mengerjakan ujian tidak akan terputus.</div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Konfirmasi & Aktifkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function copyText(text, btn) {
        if (!navigator.clipboard) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
        } else {
            navigator.clipboard.writeText(text);
        }

        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
        btn.classList.add('btn-success');
        btn.classList.remove('btn-outline-secondary');

        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-secondary');
        }, 2000);
    }

    function openAddonModal(subscriptionId, tokenStr, currentQuota, quotaLabel) {
        const form = document.getElementById('addonForm');
        form.action = `/token/${subscriptionId}/addons`;
        document.getElementById('addonModalTokenDisplay').innerText = tokenStr || '-';
        document.getElementById('addonModalQuotaDisplay').innerText = quotaLabel || (currentQuota ? currentQuota + ' Siswa' : 'Unlimited');
        selectAddonType('extra_duration');
        new bootstrap.Modal(document.getElementById('addonModal')).show();
    }

    function selectAddonType(type) {
        document.getElementById('addonTypeInput').value = type;
        const durationInputs = document.querySelectorAll('#panel-duration input[type="radio"]');
        const quotaInputs = document.querySelectorAll('#panel-quota input[type="radio"]');

        if (type === 'extra_duration') {
            durationInputs.forEach((el, idx) => {
                el.disabled = false;
                if (idx === 0) el.checked = true;
            });
            quotaInputs.forEach(el => {
                el.disabled = true;
                el.checked = false;
            });
        } else {
            quotaInputs.forEach((el, idx) => {
                el.disabled = false;
                if (idx === 0) el.checked = true;
            });
            durationInputs.forEach(el => {
                el.disabled = true;
                el.checked = false;
            });
        }
    }

    (function () {
        const feedUrl = @js(route('monitoring.feed'));
        const proctorStatusUrl = @js(route('monitoring.proctor-status'));
        const selectedExamUrlId = @js($selectedExamUrlId);
        const refreshInfo = document.getElementById('refreshInfo');
        const tbody = document.getElementById('sessionsBody');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const INTERVAL = 10000;

        // Countdown Timer Violation Token Berbasis Target Timestamp (Anti-Throttling saat buka tab lain)
        const initialViolationExpiresAt = @js($activeViolationToken && ! $activeViolationToken->isExpired() ? $activeViolationToken->expires_at?->toIso8601String() : null);
        let targetExpiresAtMs = initialViolationExpiresAt ? new Date(initialViolationExpiresAt).getTime() : null;

        const timerEl = document.getElementById('violationTimer');
        const timerBadge = document.getElementById('violationTimerBadge');
        const tokenDisplay = document.getElementById('violationTokenDisplay');
        const btnCopy = document.getElementById('btnCopyViolation');
        const btnGenText = document.getElementById('btnGenerateViolationText');
        let isExpiredState = false;

        function updateTimer() {
            if (!targetExpiresAtMs) return;

            const now = Date.now();
            const diffSeconds = Math.max(0, Math.floor((targetExpiresAtMs - now) / 1000));

            if (timerEl) {
                const mins = Math.floor(diffSeconds / 60);
                const secs = diffSeconds % 60;
                timerEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            }

            if (diffSeconds <= 0) {
                if (!isExpiredState) {
                    markViolationTokenExpired();
                }
            } else {
                if (isExpiredState) {
                    restoreViolationTokenActive();
                }
            }
        }

        function markViolationTokenExpired() {
            isExpiredState = true;
            targetExpiresAtMs = null;
            if (timerBadge) {
                timerBadge.className = 'badge bg-secondary text-white rounded-pill px-3 py-1 mb-1 d-inline-block';
            }
            if (timerEl) {
                timerEl.textContent = '00:00 (Kedaluwarsa)';
            }
            if (tokenDisplay) {
                tokenDisplay.classList.add('text-muted', 'text-decoration-line-through');
                tokenDisplay.classList.remove('text-danger');
            }
            if (btnCopy) {
                btnCopy.classList.add('d-none');
            }
            if (btnGenText) {
                btnGenText.textContent = 'Buat Kode Pelanggaran Baru';
            }
        }

        function restoreViolationTokenActive() {
            isExpiredState = false;
            if (timerBadge) {
                timerBadge.className = 'badge bg-danger text-white rounded-pill px-3 py-1 mb-1 d-inline-block';
            }
            if (tokenDisplay) {
                tokenDisplay.classList.remove('text-muted', 'text-decoration-line-through');
                tokenDisplay.classList.add('text-danger');
            }
            if (btnCopy) {
                btnCopy.classList.remove('d-none');
            }
            if (btnGenText) {
                btnGenText.textContent = 'Perbarui Kode Sekarang';
            }
        }

        if (targetExpiresAtMs) {
            updateTimer();
            setInterval(updateTimer, 1000);
        }

        // Tangani perpindahan tab browser: saat kembali ke tab ini, hitung ulang sisa detik & sinkronkan ke server
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                updateTimer();
                syncProctorTokens();
            }
        });

        window.addEventListener('focus', () => {
            updateTimer();
            syncProctorTokens();
        });

        async function syncProctorTokens() {
            try {
                const url = new URL(proctorStatusUrl, window.location.origin);
                if (selectedExamUrlId) {
                    url.searchParams.set('exam_url_id', selectedExamUrlId);
                }
                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;

                const data = await res.json();
                if (data.success && data.violation) {
                    if (data.violation.is_active && !data.violation.is_expired && data.violation.remaining_seconds > 0) {
                        const newExpiresMs = data.violation.expires_at_timestamp 
                            || (data.violation.expires_at_iso ? new Date(data.violation.expires_at_iso).getTime() : (Date.now() + data.violation.remaining_seconds * 1000));
                        targetExpiresAtMs = newExpiresMs;
                        if (tokenDisplay) {
                            tokenDisplay.textContent = data.violation.token;
                        }
                        const usageDisplay = document.getElementById('violationUsageDisplay');
                        if (usageDisplay) {
                            usageDisplay.textContent = `Digunakan ${data.violation.usage_count} kali`;
                        }
                        restoreViolationTokenActive();
                        updateTimer();
                    } else {
                        markViolationTokenExpired();
                    }
                } else if (!data.violation) {
                    markViolationTokenExpired();
                }
            } catch (err) {
                console.error('Gagal sinkron status token pelanggaran:', err);
            }
        }

        function render(data) {
            // Perbarui kartu statistik.
            Object.entries(data.summary).forEach(([key, value]) => {
                const el = document.querySelector(`[data-summary="${key}"]`);
                if (el) el.textContent = value;
            });

            // Perbarui status & durasi baris yang sudah ada
            data.sessions.forEach((s) => {
                const row = document.querySelector(`[data-session-row="${s.id}"]`);
                if (row) {
                    const statusCell = row.querySelector('[data-status]');
                    if (statusCell) {
                        const meta = s.status_badge || { label: s.status, badge: 'bg-secondary' };
                        statusCell.innerHTML = `<span class="badge rounded-pill ${meta.badge} px-3 py-2">${meta.label}</span>`;
                    }

                    const durCell = row.querySelector('[data-duration]');
                    if (durCell) durCell.textContent = s.duration ?? '-';

                    const vioCell = row.querySelector('[data-violations]');
                    if (vioCell) {
                        if (s.is_blocked) {
                            vioCell.innerHTML = `<span class="badge bg-danger text-white rounded-pill px-2 py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>${s.violation_count} / ${s.max_violations ?? '-'}</span>`;
                        } else if (s.violation_count > 0) {
                            vioCell.innerHTML = `<span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">${s.violation_count} / ${s.max_violations ?? '3'}</span>`;
                        } else {
                            vioCell.innerHTML = '<span class="text-muted">0</span>';
                        }
                    }

                    const actionCell = row.querySelector('[data-action]');
                    if (actionCell) {
                        if (s.is_blocked) {
                            actionCell.innerHTML = `
                                <form method="POST" action="/monitoring/sesi/${s.id}/buka-blokir" class="d-inline" onsubmit="return confirm('Buka blokir siswa ${s.student_name} agar dapat melanjutkan ujian?');">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-3 px-3 py-1.5 d-inline-flex align-items-center gap-1 fw-semibold" title="Buka blokir siswa">
                                        <i class="bi bi-unlock-fill me-1"></i> Buka Blokir (Unblock)
                                    </button>
                                </form>
                            `;
                            row.classList.add('table-danger-subtle');
                        } else if (s.status === 'masuk') {
                            actionCell.innerHTML = `
                                <form method="POST" action="/monitoring/sesi/${s.id}/akhiri" class="d-inline" onsubmit="return confirm('Akhiri sesi ${s.student_name}?');">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">Akhiri</button>
                                </form>
                            `;
                            row.classList.remove('table-danger-subtle');
                        } else {
                            actionCell.innerHTML = '<span class="text-muted small">&mdash;</span>';
                            row.classList.remove('table-danger-subtle');
                        }
                    }
                }
            });
        }

        async function poll() {
            try {
                const res = await fetch(feedUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);

                const payload = await res.json();
                render(payload.data);
                syncProctorTokens();

                refreshInfo.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Terhubung';
                refreshInfo.className = 'badge rounded-pill bg-light text-secondary fw-medium px-3 py-2';
            } catch (e) {
                refreshInfo.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>Gagal menyegarkan';
                refreshInfo.className = 'badge rounded-pill bg-danger-subtle text-danger fw-medium px-3 py-2';
            }
        }

        setInterval(poll, INTERVAL);
    })();
</script>
@endpush
