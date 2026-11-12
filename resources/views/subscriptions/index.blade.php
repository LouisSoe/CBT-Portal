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
                    <table class="table align-middle mb-0" style="min-width: 820px;">
                        <thead>
                            <tr class="text-secondary small">
                                <th class="fw-semibold border-0" style="min-width: 150px;">NO. PESANAN</th>
                                <th class="fw-semibold border-0" style="min-width: 160px;">PAKET</th>
                                <th class="fw-semibold border-0" style="min-width: 130px;">TOKEN SISWA</th>
                                <th class="fw-semibold border-0" style="min-width: 180px;">LINK SOAL TERIKAT</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 80px;">SESI</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 130px;">AKSI</th>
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
                                        <div class="d-inline-flex gap-1">
                                            @if ($subscription->isTokenUsable())
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 px-2"
                                                        title="Pasangkan Ujian"
                                                        onclick="openAssignExamModal(@js($subscription->id), @js($subscription->exam_url_id), @js($subscription->token))">
                                                    <i class="bi bi-link"></i> Pasangkan
                                                </button>
                                            @endif
                                            <a href="{{ route('subscriptions.show', $subscription->order_id) }}"
                                               class="btn btn-sm btn-outline-secondary rounded-3 px-3">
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
</script>
@endpush
