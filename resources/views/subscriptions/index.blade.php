@extends('layouts.app')

@section('title', 'Token Saya')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Token Kelas Saya</h1>
            <p class="text-secondary mb-0">Kelola token ujian kelas Anda, atur jadwal pelaksanaan, dan hubungkan dengan link soal.</p>
        </div>

        <a href="{{ route('plans.index') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center flex-shrink-0">
            <i class="bi bi-cart-plus fs-5 me-2"></i> Beli Token Baru
        </a>
    </div>

    {{-- Bantuan Praktis 3 Jenis Token (Collapsible, tidak menutupi konten utama) --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between cursor-pointer" data-bs-toggle="collapse" data-bs-target="#tokenGuideCollapse" aria-expanded="false" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle text-secondary fs-5"></i>
                    <span class="fw-semibold text-dark small">Panduan: Mengenal 3 Jenis Token CBT</span>
                </div>
                <span class="small text-muted d-flex align-items-center gap-1">
                    <span>Buka Panduan</span> <i class="bi bi-chevron-down"></i>
                </span>
            </div>
            <div class="collapse pt-3" id="tokenGuideCollapse">
                <div class="row g-3 small">
                    <div class="col-12 col-md-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <strong class="text-dark d-block mb-1">1. Token Kelas (Untuk Siswa)</strong>
                            <p class="text-secondary mb-0">Bagikan kode ini kepada seluruh siswa di kelas untuk mulai masuk ujian di aplikasi CBT.</p>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <strong class="text-dark d-block mb-1">2. Token Pelanggaran (Buka Kunci)</strong>
                            <p class="text-secondary mb-0">Berikan 6 digit ini jika ada siswa yang layarnya terkunci karena tidak sengaja keluar aplikasi.</p>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <strong class="text-dark d-block mb-1">3. Token Keluar (Izin Keluar)</strong>
                            <p class="text-secondary mb-0">Berikan kode ini hanya kepada siswa yang sudah selesai ujian agar bisa menutup aplikasi.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Selector Ujian Aktif (jika ada token aktif) --}}
    @if ($usableSubscriptions->isNotEmpty())
        <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 p-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="bi bi-collection-play fs-4"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark mb-0 fs-6">Pilih Ujian Aktif</div>
                            <div class="text-secondary small">
                                Beralih ujian untuk melihat Token Kelas, Token Pelanggaran, dan Token Keluar spesifik per ujian.
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 w-100 w-md-auto">
                        <label for="examSwitcher" class="text-secondary small fw-semibold text-nowrap d-none d-sm-inline">Ujian Terpilih:</label>
                        <select id="examSwitcher" class="form-select rounded-3 py-2 fw-semibold border-primary-subtle bg-light text-dark" style="min-width: 260px;" onchange="switchExam(this.value)">
                            @foreach ($usableSubscriptions->unique(fn($s) => $s->exam_url_id ?? ('no-exam-' . $s->id)) as $sub)
                                @php
                                    $eu = $sub->examUrl;
                                    $examTitle = $eu ? $eu->exam_name : 'Belum Dipasangkan Ujian (' . \Illuminate\Support\Str::limit($sub->token, 10) . ')';
                                @endphp
                                <option value="{{ $eu?->id ?? '' }}" {{ (string)($eu?->id) === (string)$selectedExamUrlId ? 'selected' : '' }}>
                                    {{ $examTitle }}
                                </option>
                            @endforeach
                            <option value="" {{ empty($selectedExamUrlId) ? 'selected' : '' }}>
                                &bull; Semua Ujian / Token Global &bull;
                            </option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Token Aktif Utama (Bisa 1 atau Lebih Token untuk Kelas-Kelas Berbeda) --}}
    @if ($activeTokens->isNotEmpty())
        @if ($activeTokens->count() === 1)
            @php $item = $activeTokens->first(); @endphp
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border">
                                TOKEN KELAS AKTIF
                            </span>
                            @if ($item->isTrial())
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-gift me-1"></i> Bonus Trial
                                </span>
                            @endif
                            <span class="badge bg-light text-secondary border">
                                <i class="bi bi-people me-1"></i> {{ $item->activation_sessions_count }} Sesi Siswa
                            </span>
                        </div>

                        @if ($item->examUrl)
                            <div class="small text-secondary">
                                Terikat Soal: <strong class="text-dark">{{ $item->examUrl->exam_name }}</strong>
                            </div>
                        @else
                            <div class="small text-danger fw-semibold">
                                <i class="bi bi-exclamation-circle me-1"></i> Belum terikat ke tautan soal
                            </div>
                        @endif
                    </div>

                    <div class="token-display-box my-3">
                        {{ $item->token }}
                    </div>

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 pt-2">
                        <div class="small text-secondary">
                            <strong>{{ $item->planOption?->name }}</strong> &bull;
                            Kuota {{ $item->maxStudents() ?? 40 }} Siswa &bull;
                            @if ($item->token_expired_at)
                                Berlaku hingga <strong class="text-dark">{{ $item->token_expired_at->translatedFormat('d M Y, H:i') }} WIB</strong>
                            @else
                                <span class="text-dark fw-semibold">Belum Dijadwalkan (Durasi {{ $item->planOption?->duration_hours ?? 2 }} Jam)</span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary rounded-3 px-3"
                                    onclick="copyText(@js($item->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Token
                            </button>
                            @if ($item->canExtendEmergency())
                                <form method="POST" action="{{ route('subscriptions.extend-emergency', $item) }}" class="d-inline"
                                      onsubmit="return confirm('Perpanjang waktu ujian secara darurat sebesar +5 MENIT gratis? Fitur ini hanya dapat digunakan 1x untuk token ini.')">
                                    @csrf
                                    <button type="submit" class="btn btn-warning rounded-3 px-3 fw-semibold text-dark">
                                        <i class="bi bi-stopwatch me-1"></i> +5 Mnt Darurat (Gratis)
                                    </button>
                                </form>
                            @elseif ($item->emergency_extensions_used >= 1)
                                <button type="button" class="btn btn-light border text-muted rounded-3 px-3" disabled title="Jatah perpanjangan darurat 5 menit gratis sudah digunakan">
                                    <i class="bi bi-check-circle-fill text-secondary me-1"></i> Darurat 5m Terpakai
                                </button>
                            @endif
                            <button type="button" class="btn btn-outline-success rounded-3 px-3 fw-semibold text-nowrap d-inline-flex align-items-center gap-1"
                                    onclick="openAddonModal(@js($item->id), @js($item->token), @js($item->maxStudents() ?? 'Unlimited'), @js($item->quotaLabel()), @js($item->isUnlimitedStudents()))">
                                <i class="bi bi-plus-circle"></i> Tambah Siswa / Waktu
                            </button>
                            @if (! $item->scheduled_start_at)
                                <form method="POST" action="{{ route('subscriptions.update-schedule', $item) }}" class="d-inline"
                                      onsubmit="return confirm('Mulai ujian sekarang? Token akan aktif selama {{ $item->planOption?->duration_hours ?? 2 }} jam ke depan.')">
                                    @csrf
                                    <input type="hidden" name="start_now" value="1">
                                    <button type="submit" class="btn btn-outline-secondary rounded-3 px-3">
                                        <i class="bi bi-play-circle me-1"></i> Mulai Sekarang
                                    </button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-outline-secondary rounded-3 px-3"
                                    onclick="openScheduleModal(@js($item->id), @js($item->token), @js($item->planOption?->duration_hours ?? 2))">
                                <i class="bi bi-calendar-event me-1"></i> {{ $item->scheduled_start_at ? 'Ubah Jadwal' : 'Atur Jadwal' }}
                            </button>
                            @if ($item->isTokenUsable())
                                <button type="button" class="btn btn-outline-secondary rounded-3 px-3"
                                        onclick="openAssignExamModal(@js($item->id), @js($item->exam_url_id), @js($item->token))">
                                    <i class="bi bi-link me-1"></i> {{ $item->exam_url_id ? 'Ganti Soal' : 'Hubungkan Soal' }}
                                </button>
                            @endif
                            <a href="{{ route('subscriptions.show', $item->order_id) }}"
                               class="btn btn-outline-secondary rounded-3 px-3">
                                Detail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Lebih dari 1 Token Aktif untuk Ujian ini (Multi-Kelas) --}}
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3 pb-3 border-bottom">
                        <div>
                            <h5 class="fw-bold text-dark mb-1 fs-6">
                                TOKEN KELAS AKTIF ({{ $activeTokens->count() }} KELAS)
                            </h5>
                            <p class="small text-secondary mb-0">
                                Setiap kelas menggunakan token tersendiri untuk membuka soal yang sama.
                            </p>
                        </div>
                        @if ($selectedExam)
                            <div class="bg-light px-3 py-1 rounded-3 small border">
                                Ujian: <strong class="text-dark">{{ $selectedExam->exam_name }}</strong>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($activeTokens as $idx => $item)
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="badge bg-white text-dark border rounded-pill px-2 py-0.5">
                                                Kelas #{{ $idx + 1 }}
                                            </span>
                                            <span class="small text-secondary">
                                                {{ $item->planOption?->name }} &bull; s/d {{ $item->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB
                                            </span>
                                            <span class="badge bg-white text-secondary border">
                                                {{ $item->activation_sessions_count }} Siswa
                                            </span>
                                        </div>

                                        <div class="fw-bold font-monospace text-dark fs-4 my-1" style="letter-spacing: 2px;">
                                            {{ $item->token }}
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3"
                                                onclick="copyText(@js($item->token), this)">
                                            <i class="bi bi-clipboard me-1"></i> Salin Token #{{ $idx + 1 }}
                                        </button>
                                        @if ($item->canExtendEmergency())
                                            <form method="POST" action="{{ route('subscriptions.extend-emergency', $item) }}" class="d-inline"
                                                  onsubmit="return confirm('Perpanjang waktu ujian secara darurat sebesar +5 MENIT gratis?')">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm rounded-3 px-2 text-dark fw-semibold" title="Perpanjang Darurat +5 Menit Gratis">
                                                    <i class="bi bi-stopwatch"></i> +5 Mnt
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button" class="btn btn-outline-success btn-sm rounded-3 px-2 fw-semibold text-nowrap d-inline-flex align-items-center gap-1"
                                                title="Tambah Kuota / Waktu"
                                                onclick="openAddonModal(@js($item->id), @js($item->token), @js($item->maxStudents() ?? 'Unlimited'), @js($item->quotaLabel()), @js($item->isUnlimitedStudents()))">
                                            <i class="bi bi-plus-circle"></i> Top-up
                                        </button>
                                        @if ($item->isTokenUsable())
                                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3"
                                                    onclick="openAssignExamModal(@js($item->id), @js($item->exam_url_id), @js($item->token))">
                                                <i class="bi bi-link me-1"></i> Ganti
                                            </button>
                                        @endif
                                        <a href="{{ route('subscriptions.show', $item->order_id) }}"
                                           class="btn btn-outline-secondary btn-sm rounded-3 px-3">
                                            Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="alert alert-secondary border bg-white rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
            <i class="bi bi-info-circle fs-5 flex-shrink-0 text-dark"></i>
            <div class="small">
                <strong>Anda belum punya token aktif{{ $selectedExam ? ' untuk ujian ini' : '' }}.</strong>
                Beli paket terlebih dahulu agar siswa dapat masuk ujian dengan token.
            </div>
        </div>
    @endif

    <h5 class="fw-bold text-dark mb-1">Riwayat Transaksi</h5>
    {{-- Riwayat --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($subscriptions->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-receipt text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada pembelian</h6>
                    <p class="text-secondary small mb-3">Riwayat pembelian token Anda akan tampil di sini.</p>
                    <a href="{{ route('plans.index') }}" class="btn btn-primary rounded-3 px-4">
                        <i class="bi bi-cart-plus me-1"></i> Beli Token
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 980px;">
                        <thead>
                            <tr class="text-secondary small">
                                <th class="fw-semibold border-0" style="min-width: 150px;">NO. PESANAN</th>
                                <th class="fw-semibold border-0" style="min-width: 160px;">PAKET</th>
                                <th class="fw-semibold border-0" style="min-width: 130px;">TOKEN SISWA</th>
                                <th class="fw-semibold border-0" style="min-width: 180px;">LINK SOAL TERIKAT</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 80px;">SESI</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 220px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($subscriptions as $subscription)
                                @php
                                    $badge = match ($subscription->status) {
                                        'paid' => 'bg-success-subtle text-success',
                                        'pending' => 'bg-warning-subtle text-warning-emphasis',
                                        'failed', 'expired' => 'bg-danger-subtle text-danger',
                                        default => 'bg-secondary-subtle text-secondary',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark" style="font-size: .8rem;">
                                            {{ $subscription->order_id }}
                                            @if ($subscription->assigned_to_user_id === auth()->id())
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5 ms-1" style="font-size: .65rem;">
                                                    <i class="bi bi-building me-0.5"></i> Dari Sekolah
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            {{ $subscription->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                        </div>
                                    </td>

                                    <td>
                                        <div class="text-dark small fw-semibold">
                                            {{ $subscription->planOption?->name ?? '-' }}
                                            @if ($subscription->isTrial())
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0.5 ms-1" style="font-size: .65rem;">
                                                    <i class="bi bi-gift-fill me-0.5"></i> Trial
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            @if ($subscription->isTrial())
                                                Gratis (Rp 0) &bull; Kuota {{ $subscription->maxStudents() ?? 40 }} Siswa
                                            @else
                                                Rp {{ number_format((float) $subscription->amount, 0, ',', '.') }} &bull; Kuota {{ $subscription->maxStudents() ? $subscription->maxStudents().' Siswa' : 'Unlimited' }}
                                            @endif
                                        </div>
                                    </td>

                                    <td style="max-width: 14rem;">
                                        @if ($subscription->isTokenUsable())
                                            <span class="text-dark fw-bold" style="font-family: 'Courier New', monospace; font-size: .8rem;">
                                                {{ \Illuminate\Support\Str::limit($subscription->token, 20) }}
                                            </span>
                                            <div class="text-muted" style="font-size: .7rem;">
                                                hingga {{ $subscription->token_expired_at?->translatedFormat('d M Y, H:i') }}
                                            </div>
                                        @elseif ($subscription->token)
                                            <span class="text-muted small">Kedaluwarsa</span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($subscription->examUrl)
                                            <div class="fw-semibold text-primary small d-flex align-items-center gap-1">
                                                <i class="bi bi-file-earmark-check"></i> {{ $subscription->examUrl->exam_name }}
                                            </div>
                                        @elseif ($subscription->isTokenUsable())
                                            <span class="badge bg-warning-subtle text-warning-emphasis fw-normal">
                                                Belum Dipilih
                                            </span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark fw-semibold">
                                            {{ $subscription->activation_sessions_count }}
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $badge }} px-3 py-2">
                                            {{ strtoupper($subscription->status) }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1.5 flex-nowrap">
                                            @if ($subscription->canExtendEmergency())
                                                <form method="POST" action="{{ route('subscriptions.extend-emergency', $subscription) }}" class="d-inline m-0 p-0"
                                                      onsubmit="return confirm('Perpanjang waktu token darurat +5 menit gratis?')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-warning rounded-3 text-dark fw-semibold text-nowrap d-inline-flex align-items-center gap-1 shadow-xs px-2.5 py-1" title="Perpanjang Darurat +5 Menit Gratis (Tersedia dalam 30 menit setelah expired)">
                                                        <i class="bi bi-stopwatch-fill"></i> +5m
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($subscription->token && ($subscription->isTokenUsable() || $subscription->isPaid() || $subscription->token_expired_at?->diffInHours(now(), false) <= 48))
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-success rounded-3 fw-semibold text-nowrap d-inline-flex align-items-center gap-1 px-2.5 py-1"
                                                        title="Tambah Kuota Siswa / Waktu"
                                                        onclick="openAddonModal(@js($subscription->id), @js($subscription->token), @js($subscription->maxStudents() ?? 'Unlimited'), @js($subscription->quotaLabel()), @js($subscription->isUnlimitedStudents()))">
                                                    <i class="bi bi-plus-circle"></i> Top-up
                                                </button>
                                            @endif
                                            @if ($subscription->isTokenUsable())
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 text-nowrap d-inline-flex align-items-center justify-content-center px-2 py-1"
                                                        title="Hubungkan Soal Ujian"
                                                        onclick="openAssignExamModal(@js($subscription->id), @js($subscription->exam_url_id), @js($subscription->token))">
                                                    <i class="bi bi-link-45deg"></i>
                                                </button>
                                            @endif
                                            <a href="{{ route('subscriptions.show', $subscription->order_id) }}"
                                               class="btn btn-sm btn-outline-secondary rounded-3 text-nowrap d-inline-flex align-items-center px-2.5 py-1">
                                                Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    {{-- Modal Pasangkan Ujian ke Token --}}
    <div class="modal fade" id="assignExamModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" id="assignExamForm" action="">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark">Hubungkan Link Soal ke Token</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <p class="text-secondary small mb-3">
                            Pilih tautan soal (Google Forms / Quizizz) yang akan dibuka saat siswa memasukkan token ini di aplikasi.
                        </p>

                        <div class="mb-3">
                            <label class="form-label text-secondary fw-semibold small">KODE TOKEN KELAS</label>
                            <input type="text" class="form-control rounded-3 py-2 bg-light fw-bold font-monospace" id="assignModalTokenDisplay" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="assign_exam_url_id" class="form-label text-secondary fw-semibold small">PILIH TAUTAN SOAL UJIAN</label>
                            <select name="exam_url_id" id="assign_exam_url_id" class="form-select rounded-3 py-2">
                                <option value="">-- Lepas Tautan (Belum Terhubung) --</option>
                                @foreach ($examUrls as $eu)
                                    <option value="{{ $eu->id }}">
                                        {{ $eu->exam_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-secondary">
                                Siswa yang memasukkan token ini akan langsung diarahkan ke soal yang dipilih.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan Tautan Soal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Atur Jadwal Ujian --}}
    <div class="modal fade" id="scheduleModal" tabindex="-1" aria-labelledby="scheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="scheduleForm" method="POST" action="">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark" id="scheduleModalLabel">Atur Jadwal Ujian</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <p class="text-secondary small mb-3">
                            Tentukan tanggal dan jam mulai ujian. Ujian akan aktif selama durasi paket sejak jam mulai.
                        </p>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Token Kelas</label>
                            <input type="text" id="scheduleModalTokenDisplay" class="form-control rounded-3 font-monospace bg-light" readonly>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="modal_scheduled_date" class="form-label small fw-semibold text-dark">Tanggal Ujian <span class="text-danger">*</span></label>
                                <input type="date" name="scheduled_date" id="modal_scheduled_date" class="form-control rounded-3"
                                       value="{{ now()->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="modal_start_time" class="form-label small fw-semibold text-dark">Jam Mulai <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="modal_start_time" class="form-control rounded-3"
                                       value="{{ now()->addMinutes(5)->format('H:i') }}" required>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 bg-light border">
                            <div class="d-flex align-items-center gap-2 small text-secondary">
                                <i class="bi bi-info-circle text-primary fs-5 flex-shrink-0"></i>
                                <div>
                                    Durasi ujian: <strong class="text-dark"><span id="scheduleDurationDisplay">2</span> Jam</strong>. Token akan otomatis kedaluwarsa setelah durasi tersebut berakhir.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Kuota & Durasi (Addon) --}}
    {{-- Modal Tambah Kuota & Durasi (Addon) --}}
    <div class="modal fade" id="addonModal" tabindex="-1" aria-labelledby="addonModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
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
                        <div class="p-3 rounded-3 bg-light border mb-4">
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

                        <div class="row g-4">
                            {{-- Kolom 1: Tambah Durasi Ujian --}}
                            <div class="col-12 col-md-6">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label small fw-bold text-dark mb-0">
                                        <i class="bi bi-clock-history text-primary me-1"></i> 1. Tambah Durasi Ujian
                                    </label>
                                    <span class="badge bg-light text-secondary border small">Opsional</span>
                                </div>
                                <div class="d-flex flex-column gap-2">
                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="duration_option" value="0" class="form-check-input mt-0" checked onchange="updateAddonCalculation()">
                                            <div>
                                                <span class="text-dark small fw-semibold d-block">Tidak tambah durasi</span>
                                            </div>
                                        </div>
                                        <span class="text-muted small">Rp 0</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="duration_option" value="30" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+30 Menit</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Tambahan darurat di kelas</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 3.000</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="duration_option" value="60" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+1 Jam (60 Menit)</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Cukup untuk 1 sesi tambahan</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 5.000</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="duration_option" value="120" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+2 Jam (120 Menit)</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Perpanjangan hingga sore</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary fw-semibold px-2 py-1">Rp 8.000</span>
                                    </label>
                                </div>
                            </div>

                            {{-- Kolom 2: Tambah Kuota Siswa --}}
                            <div class="col-12 col-md-6">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label small fw-bold text-dark mb-0">
                                        <i class="bi bi-people text-success me-1"></i> 2. Tambah Kuota Siswa
                                    </label>
                                    <span class="badge bg-light text-secondary border small">Opsional</span>
                                </div>

                                <div id="addonModalUnlimitedNotice" class="alert alert-info py-2 px-3 small rounded-3 d-none mb-2">
                                    <i class="bi bi-check-circle-fill me-1"></i> Token ini sudah <strong>Siswa Tak Terbatas (Unlimited)</strong>.
                                </div>

                                <div class="d-flex flex-column gap-2" id="addonQuotaOptionsContainer">
                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="quota_option" value="none" class="form-check-input mt-0" checked onchange="updateAddonCalculation()">
                                            <div>
                                                <span class="text-dark small fw-semibold d-block">Tidak tambah kuota</span>
                                            </div>
                                        </div>
                                        <span class="text-muted small">Rp 0</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="quota_option" value="10" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+10 Siswa</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Untuk susulan / kelas kecil</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">Rp 5.000</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="quota_option" value="25" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+25 Siswa</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Muat 1 rombel tambahan</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">Rp 10.000</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="quota_option" value="50" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">+50 Siswa</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Kapasitas gabungan kelas</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-success-subtle text-success fw-semibold px-2 py-1">Rp 18.000</span>
                                    </label>

                                    <label class="p-2.5 px-3 rounded-3 border d-flex justify-content-between align-items-center cursor-pointer hover-bg-light mb-0" style="cursor: pointer;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="quota_option" value="unlimited" class="form-check-input mt-0" onchange="updateAddonCalculation()">
                                            <div>
                                                <strong class="text-dark small d-block">Upgrade Unlimited</strong>
                                                <span class="text-secondary" style="font-size: .75rem;">Bebas tanpa batas kuota</span>
                                            </div>
                                        </div>
                                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1">Rp 20.000</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Metode Pembayaran Midtrans --}}
                        <div class="mt-4 pt-2 border-top">
                            <label class="form-label small fw-bold text-dark mb-2">
                                <i class="bi bi-credit-card-2-front text-primary me-1"></i> 3. Pilih Metode Pembayaran (Midtrans)
                            </label>
                            <div class="row g-2">
                                <div class="col-12 col-sm-4">
                                    <label class="p-2.5 rounded-3 border d-flex align-items-center gap-2 cursor-pointer w-100 mb-0 hover-bg-light" style="cursor: pointer;">
                                        <input type="radio" name="payment_method" value="bca_va" class="form-check-input mt-0" checked>
                                        <span class="small fw-semibold text-dark">BCA VA</span>
                                    </label>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="p-2.5 rounded-3 border d-flex align-items-center gap-2 cursor-pointer w-100 mb-0 hover-bg-light" style="cursor: pointer;">
                                        <input type="radio" name="payment_method" value="bri_va" class="form-check-input mt-0">
                                        <span class="small fw-semibold text-dark">BRI VA</span>
                                    </label>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label class="p-2.5 rounded-3 border d-flex align-items-center gap-2 cursor-pointer w-100 mb-0 hover-bg-light" style="cursor: pointer;">
                                        <input type="radio" name="payment_method" value="mandiri_va" class="form-check-input mt-0">
                                        <span class="small fw-semibold text-dark">Mandiri Bill</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Ringkasan Pilihan & Total --}}
                        <div class="mt-4 p-3 rounded-3 border bg-light">
                            <div class="fw-bold text-dark small mb-2 d-flex align-items-center gap-1">
                                <i class="bi bi-receipt"></i> Ringkasan Top-Up yang Dipilih:
                            </div>

                            <div id="addonSummaryEmpty" class="text-secondary small py-2">
                                <i class="bi bi-info-circle me-1"></i> Silakan pilih salah satu atau kedua opsi di atas (durasi atau kuota siswa) untuk melanjutkan pembayaran.
                            </div>

                            <div id="addonSummaryList" class="d-none">
                                <div id="addonSummaryDurationRow" class="d-none justify-content-between small py-1 text-secondary">
                                    <span><i class="bi bi-clock-history text-primary me-1"></i> <span id="addonSummaryDurationLabel">-</span></span>
                                    <span class="fw-semibold text-dark" id="addonSummaryDurationPrice">Rp 0</span>
                                </div>
                                <div id="addonSummaryQuotaRow" class="d-none justify-content-between small py-1 text-secondary">
                                    <span><i class="bi bi-people text-success me-1"></i> <span id="addonSummaryQuotaLabel">-</span></span>
                                    <span class="fw-semibold text-dark" id="addonSummaryQuotaPrice">Rp 0</span>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark small">Total Pembayaran:</span>
                                    <span class="fw-bold text-primary fs-5" id="addonSummaryTotal">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 rounded-3 mt-3 mb-0 d-flex gap-2 align-items-center small">
                            <i class="bi bi-shield-check fs-5 text-primary flex-shrink-0"></i>
                            <div>Setelah konfirmasi, Anda akan diarahkan ke halaman pembayaran Virtual Account Midtrans. Tambahan durasi/kuota aktif otomatis setelah pembayaran lunas.</div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="addonSubmitBtn" class="btn btn-primary rounded-3 px-4 fw-semibold" disabled>
                            Lanjut ke Pembayaran Midtrans <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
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

    function switchExam(examUrlId) {
        const url = new URL(window.location.href);
        if (examUrlId) {
            url.searchParams.set('exam_url_id', examUrlId);
        } else {
            url.searchParams.delete('exam_url_id');
        }
        window.location.href = url.toString();
    }

    function openAssignExamModal(subscriptionId, currentExamUrlId, tokenStr) {
        const form = document.getElementById('assignExamForm');
        form.action = `/token/${subscriptionId}/pasangkan-ujian`;
        document.getElementById('assignModalTokenDisplay').value = tokenStr || '-';
        document.getElementById('assign_exam_url_id').value = currentExamUrlId || '';
        new bootstrap.Modal(document.getElementById('assignExamModal')).show();
    }

    function openScheduleModal(subscriptionId, tokenStr, durationHours) {
        const form = document.getElementById('scheduleForm');
        form.action = `/token/${subscriptionId}/jadwalkan`;
        document.getElementById('scheduleModalTokenDisplay').value = tokenStr || '-';
        document.getElementById('scheduleDurationDisplay').innerText = durationHours || '2';
        new bootstrap.Modal(document.getElementById('scheduleModal')).show();
    }

    function formatRupiah(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function openAddonModal(subscriptionId, tokenStr, currentQuota, quotaLabel, isUnlimited) {
        const form = document.getElementById('addonForm');
        form.action = `/token/${subscriptionId}/addons`;
        document.getElementById('addonModalTokenDisplay').innerText = tokenStr || '-';
        document.getElementById('addonModalQuotaDisplay').innerText = quotaLabel || (currentQuota ? currentQuota + ' Siswa' : 'Unlimited');

        // Reset radio buttons
        const durNone = document.querySelector('input[name="duration_option"][value="0"]');
        if (durNone) durNone.checked = true;

        const quoNone = document.querySelector('input[name="quota_option"][value="none"]');
        if (quoNone) quoNone.checked = true;

        const bcaVa = document.querySelector('input[name="payment_method"][value="bca_va"]');
        if (bcaVa) bcaVa.checked = true;

        const unlimitedNotice = document.getElementById('addonModalUnlimitedNotice');
        const quotaRadios = document.querySelectorAll('input[name="quota_option"]');

        if (isUnlimited) {
            if (unlimitedNotice) unlimitedNotice.classList.remove('d-none');
            quotaRadios.forEach(r => {
                if (r.value !== 'none') r.disabled = true;
            });
        } else {
            if (unlimitedNotice) unlimitedNotice.classList.add('d-none');
            quotaRadios.forEach(r => r.disabled = false);
        }

        updateAddonCalculation();
        new bootstrap.Modal(document.getElementById('addonModal')).show();
    }

    function updateAddonCalculation() {
        const durVal = document.querySelector('input[name="duration_option"]:checked')?.value || '0';
        const quoVal = document.querySelector('input[name="quota_option"]:checked')?.value || 'none';

        const durMap = {
            '0': { label: '', price: 0 },
            '30': { label: 'Tambahan Durasi (+30 Menit)', price: 3000 },
            '60': { label: 'Tambahan Durasi (+1 Jam / 60 Menit)', price: 5000 },
            '120': { label: 'Tambahan Durasi (+2 Jam / 120 Menit)', price: 8000 }
        };

        const quoMap = {
            'none': { label: '', price: 0 },
            '10': { label: 'Tambahan Kuota (+10 Siswa)', price: 5000 },
            '25': { label: 'Tambahan Kuota (+25 Siswa)', price: 10000 },
            '50': { label: 'Tambahan Kuota (+50 Siswa)', price: 18000 },
            'unlimited': { label: 'Upgrade ke Kuota Tanpa Batas (Unlimited)', price: 20000 }
        };

        const dur = durMap[durVal] || { label: '', price: 0 };
        const quo = quoMap[quoVal] || { label: '', price: 0 };
        const total = dur.price + quo.price;

        const emptyEl = document.getElementById('addonSummaryEmpty');
        const listEl = document.getElementById('addonSummaryList');
        const durRow = document.getElementById('addonSummaryDurationRow');
        const quoRow = document.getElementById('addonSummaryQuotaRow');
        const durLabel = document.getElementById('addonSummaryDurationLabel');
        const durPrice = document.getElementById('addonSummaryDurationPrice');
        const quoLabel = document.getElementById('addonSummaryQuotaLabel');
        const quoPrice = document.getElementById('addonSummaryQuotaPrice');
        const totalEl = document.getElementById('addonSummaryTotal');
        const submitBtn = document.getElementById('addonSubmitBtn');

        if (total <= 0) {
            emptyEl.classList.remove('d-none');
            listEl.classList.add('d-none');
            submitBtn.disabled = true;
        } else {
            emptyEl.classList.add('d-none');
            listEl.classList.remove('d-none');
            submitBtn.disabled = false;

            if (dur.price > 0) {
                durRow.classList.remove('d-none');
                durRow.classList.add('d-flex');
                durLabel.textContent = dur.label;
                durPrice.textContent = formatRupiah(dur.price);
            } else {
                durRow.classList.add('d-none');
                durRow.classList.remove('d-flex');
            }

            if (quo.price > 0) {
                quoRow.classList.remove('d-none');
                quoRow.classList.add('d-flex');
                quoLabel.textContent = quo.label;
                quoPrice.textContent = formatRupiah(quo.price);
            } else {
                quoRow.classList.add('d-none');
                quoRow.classList.remove('d-flex');
            }

            totalEl.textContent = formatRupiah(total);
        }
    }
</script>
@endpush
