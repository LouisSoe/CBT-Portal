@extends('layouts.app')

@section('title', 'Monitoring Ujian - ' . ($school->name ?? 'Sekolah'))

@php
    $statusMeta = [
        'masuk' => ['label' => 'Masuk', 'badge' => 'bg-primary-subtle text-primary', 'icon' => 'bi-box-arrow-in-right'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-clock-history'],
        'diblokir' => ['label' => 'Diblokir', 'badge' => 'bg-danger text-white', 'icon' => 'bi-shield-slash-fill'],
    ];
@endphp

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2.5 py-1.5 rounded-pill small">
                    <i class="bi bi-building me-1"></i> {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Monitoring Ujian Terpusat</h1>
            <p class="text-secondary mb-0">Pantau seluruh sesi ujian siswa yang sedang berlangsung di bawah pengawasan semua guru sekolah.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
            <a href="{{ route('school.reports.attendance.export', request()->query()) }}" class="btn btn-outline-success rounded-3 px-3 py-2 fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Rekap
            </a>

            <form method="POST" action="{{ route('school.monitoring.end-all') }}"
                  onsubmit="return confirm('Akhiri SEMUA sesi ujian siswa di sekolah ini yang masih berjalan?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger rounded-3 px-3 py-2 fw-semibold">
                    <i class="bi bi-stop-circle me-1"></i> Akhiri Semua
                </button>
            </form>
        </div>
    </div>

    
    {{-- Kartu statistik --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['key' => 'masuk', 'label' => 'MASUK', 'icon' => 'bi-box-arrow-in-right', 'warna' => '#255AF5'],
            ['key' => 'selesai', 'label' => 'SELESAI', 'icon' => 'bi-check-circle', 'warna' => '#198754'],
            ['key' => 'diblokir', 'label' => 'DIBLOKIR', 'icon' => 'bi-shield-slash-fill', 'warna' => '#dc3545'],
            ['key' => 'kedaluwarsa', 'label' => 'KEDALUWARSA', 'icon' => 'bi-clock-history', 'warna' => '#6c757d'],
            ['key' => 'hari_ini', 'label' => 'MASUK HARI INI', 'icon' => 'bi-calendar-check', 'warna' => '#0B1437'],
        ] as $kartu)
            <div class="col-6 col-md-4 col-xl">
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                    <div class="card-body p-3 p-xl-4">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi {{ $kartu['icon'] }}" style="color: {{ $kartu['warna'] }};"></i>
                            <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">
                                {{ $kartu['label'] }}
                            </span>
                        </div>
                        <h2 class="fw-bold text-dark mb-0 fs-2" data-summary="{{ $kartu['key'] }}">
                            {{ $summary[$kartu['key']] ?? 0 }}
                        </h2>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    {{-- QUICK PROCTOR TOKENS SEKOLAH (Token Pelanggaran & Token Keluar) --}}
    <div class="row g-4 mb-4">
        {{-- Card Violation Token --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge rounded-pill bg-danger-subtle text-danger px-3 py-1 fw-semibold">
                                <i class="bi bi-shield-exclamation me-1"></i>TOKEN PELANGGARAN SEKOLAH
                            </span>
                            <span class="badge bg-light text-secondary border small">Rotasi 5 Menit</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Violation Token</h5>
                        <p class="text-secondary small mb-3">
                            Diberikan kepada siswa yang terkunci karena melakukan pelanggaran agar dapat melanjutkan ujian.
                        </p>

                        <div class="p-3 rounded-3 mb-3 bg-light border border-light-subtle">
                            @if ($activeViolationToken && ! $activeViolationToken->isExpired())
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="text-muted" style="font-size: .7rem; letter-spacing: .5px;">KODE TOKEN AKTIF</div>
                                        <div class="fw-bold text-danger font-monospace" style="font-size: 1.8rem; letter-spacing: 3px;" id="violationTokenDisplay">
                                           {{ $activeViolationToken->token }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-danger text-white rounded-pill px-3 py-1 mb-1 d-inline-block">
                                            <i class="bi bi-clock-history me-1"></i>
                                            <span id="violationTimer">05:00</span>
                                        </span>
                                        <div class="text-muted small" style="font-size: .7rem;">
                                            Digunakan {{ $activeViolationToken->usage_count }} kali
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-2 text-muted">
                                    <i class="bi bi-shield-x fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                    <span class="small">Belum ada token pelanggaran aktif sekolah.</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        @if ($activeViolationToken && ! $activeViolationToken->isExpired())
                            <button type="button" class="btn btn-outline-secondary rounded-3 px-3 flex-grow-1" id="btnCopyViolation"
                                    onclick="copyText(@js($activeViolationToken->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Token
                            </button>
                        @endif
                        <form method="POST" action="{{ route('school.monitoring.generate-violation') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $filters['exam_url_id'] ?? '' }}">
                            <button type="submit" class="btn btn-outline-danger rounded-3 px-3 w-100 fw-semibold">
                                <i class="bi bi-arrow-repeat me-1"></i> {{ ($activeViolationToken && ! $activeViolationToken->isExpired()) ? 'Perbarui Kode Sekarang' : 'Buat Kode Pelanggaran' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card Exit Token --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge rounded-pill bg-success-subtle text-success px-3 py-1 fw-semibold">
                                <i class="bi bi-box-arrow-right me-1"></i>TOKEN KELUAR SEKOLAH
                            </span>
                            <span class="badge bg-light text-secondary border small">Izin Keluar Aplikasi</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Token Selesai Ujian</h5>
                        <p class="text-secondary small mb-3">
                            Diberikan kepada siswa yang telah menyelesaikan ujian agar dapat keluar dari aplikasi mode ujian terkunci.
                        </p>

                        <div class="p-3 rounded-3 mb-3 bg-light border border-light-subtle">
                            @if ($activeExitToken)
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="text-muted" style="font-size: .7rem; letter-spacing: .5px;">KODE TOKEN AKTIF</div>
                                        <div class="fw-bold text-dark font-monospace" style="font-size: 1.8rem; letter-spacing: 3px;" id="exitTokenDisplay">
                                            {{ $activeExitToken->token }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 mb-1 d-inline-block">
                                            <i class="bi bi-check-circle me-1"></i> Aktif
                                        </span>
                                        <div class="text-muted small" style="font-size: .7rem;">
                                            Digunakan {{ $activeExitToken->usage_count }} kali
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-2 text-muted">
                                    <i class="bi bi-box-arrow-right fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                    <span class="small">Belum ada token keluar aktif sekolah.</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        @if ($activeExitToken)
                            <button type="button" class="btn btn-outline-secondary rounded-3 px-3 flex-grow-1" id="btnCopyExit"
                                    onclick="copyText(@js($activeExitToken->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Token
                            </button>
                        @endif
                        <form method="POST" action="{{ route('school.monitoring.generate-exit') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $filters['exam_url_id'] ?? '' }}">
                            <button type="submit" class="btn btn-outline-primary rounded-3 px-3 w-100 fw-semibold">
                                <i class="bi bi-arrow-repeat me-1"></i> {{ $activeExitToken ? 'Buat Kode Baru' : 'Buat Kode Selesai Ujian' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- Filter bar --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('school.monitoring.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               class="form-control bg-light border-0"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari nama siswa...">
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="teacher_id" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Guru</option>
                        @foreach ($teachers as $t)
                            <option value="{{ $t->id }}" {{ ($filters['teacher_id'] ?? null) == $t->id ? 'selected' : '' }}>
                                {{ $t->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <select name="status" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="masuk" {{ ($filters['status'] ?? '') === 'masuk' ? 'selected' : '' }}>Sedang Masuk</option>
                        <option value="selesai" {{ ($filters['status'] ?? '') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="diblokir" {{ ($filters['status'] ?? '') === 'diblokir' ? 'selected' : '' }}>Diblokir</option>
                        <option value="kedaluwarsa" {{ ($filters['status'] ?? '') === 'kedaluwarsa' ? 'selected' : '' }}>Kedaluwarsa</option>
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Filter</button>
                    @if (!empty($filters['search']) || !empty($filters['teacher_id']) || !empty($filters['status']))
                        <a href="{{ route('school.monitoring.index') }}" class="btn btn-light rounded-3" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Sesi --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-0">
            @if ($sessions->isEmpty())
                <div class="text-center py-5">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3 text-muted">
                        <i class="bi bi-activity fs-1"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Tidak ada sesi ujian yang ditemukan</h5>
                    <p class="text-muted small mb-0">Belum ada siswa yang melakukan aktivasi token pada kriteria filter ini.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0" style="min-width: 900px;">
                        <thead class="bg-light">
                            <tr class="text-secondary small fw-semibold">
                                <th class="ps-4 py-3" style="min-width: 170px;">NAMA SISWA</th>
                                <th class="py-3" style="min-width: 160px;">GURU / PENGAWAS</th>
                                <th class="py-3" style="min-width: 170px;">UJIAN</th>
                                <th class="py-3" style="min-width: 150px;">WAKTU AKTIVASI</th>
                                <th class="py-3 text-center" style="min-width: 120px;">PELANGGARAN</th>
                                <th class="py-3 text-center" style="min-width: 100px;">STATUS</th>
                                <th class="pe-4 py-3 text-end" style="min-width: 110px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $s)
                                @php
                                    $meta = $s->statusBadge();
                                    $maxViolations = $s->examUrl?->max_violations;
                                @endphp
                                <tr class="{{ $s->isBlocked() ? 'table-danger-subtle' : '' }}">
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark">{{ $s->student_name }}</div>
                                        <div class="text-muted small">Token: <span class="font-monospace fw-semibold">{{ $s->token_used }}</span></div>
                                    </td>
                                    <td class="py-3">
                                        <div class="small fw-semibold text-dark">
                                            {{ $s->subscription?->user?->full_name ?? '-' }}
                                        </div>
                                        <div class="text-muted" style="font-size: .75rem;">
                                            @<span>{{ $s->subscription?->user?->username ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="small fw-semibold text-dark">{{ $s->examUrl?->exam_name ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 small text-muted">
                                        <div><i class="bi bi-clock me-1"></i> {{ $s->activated_at?->format('d M, H:i:s') }}</div>
                                        @if ($s->completed_at)
                                            <div style="font-size: .75rem;">Selesai: {{ $s->completed_at->format('H:i:s') }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 text-center small">
                                        @if ($s->isBlocked())
                                            <span class="badge bg-danger text-white rounded-pill px-2 py-1" title="{{ $s->block_reason }}">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $s->violation_count }} / {{ $maxViolations ?? '-' }}
                                            </span>
                                        @elseif ($s->violation_count > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
                                                {{ $s->violation_count }} / {{ $maxViolations ?? '3' }}
                                            </span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge {{ $meta['badge'] }} px-2.5 py-1 rounded-pill small">
                                            <i class="bi {{ $meta['icon'] }} me-1"></i> {{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        @if ($s->isBlocked())
                                            <form method="POST" action="{{ route('school.monitoring.unblock', $s) }}"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Buka blokir siswa {{ $s->student_name }} agar dapat melanjutkan ujian?');">
                                                @csrf
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-success rounded-3 px-3 py-1.5 d-inline-flex align-items-center gap-1 fw-semibold"
                                                        title="Buka blokir siswa">
                                                    <i class="bi bi-unlock-fill me-1"></i> Buka Blokir
                                                </button>
                                            </form>
                                        @elseif ($s->status === 'masuk')
                                            <form method="POST" action="{{ route('school.monitoring.end-session', $s) }}" class="d-inline"
                                                  onsubmit="return confirm('Akhiri sesi siswa {{ $s->student_name }}?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Akhiri Sesi">
                                                    <i class="bi bi-stop-circle"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($sessions->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $sessions->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- MODAL BUKA BLOKIR SEKOLAH (BANDING SISWA) --}}
    <div class="modal fade" id="schoolUnblockModal" tabindex="-1" aria-labelledby="schoolUnblockModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form method="POST" id="schoolUnblockForm" action="">
                    @csrf
                    <div class="modal-header border-bottom pb-3">
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="schoolUnblockModalLabel">
                                <i class="bi bi-unlock-fill text-success me-2"></i>Buka Blokir (Banding Siswa)
                            </h5>
                            <span class="text-muted small" id="schoolUnblockStudentName">--</span>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-0 rounded-3 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Siswa ini telah melebihi batas toleransi pelanggaran dan saat ini diblokir permanen.
                            Membuka blokir akan mengizinkan siswa masuk kembali ke ujian menggunakan <strong>Token Pelanggaran</strong>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Alasan Blokir Sebelumnya</label>
                            <input type="text" class="form-control rounded-3 bg-light" id="schoolUnblockReasonPrev" readonly>
                        </div>

                        <div class="mb-0">
                            <label for="schoolUnblockReasonInput" class="form-label small fw-semibold text-dark">
                                Catatan Alasan Pembukaan Blokir / Banding <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <input type="text"
                                   name="reason"
                                   id="schoolUnblockReasonInput"
                                   class="form-control rounded-3"
                                   placeholder="Contoh: Kendala teknis notifikasi sistem / telepon darurat">
                        </div>
                    </div>
                    <div class="modal-footer border-top pt-3 d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Setujui Banding & Buka Blokir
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

    let schoolUnblockModalInstance = null;
    function openSchoolUnblockModal(sessionId, studentName, violationCount, blockReason) {
        const form = document.getElementById('schoolUnblockForm');
        form.action = '/school/monitoring/session/' + sessionId + '/unblock';
        document.getElementById('schoolUnblockStudentName').textContent = 'Siswa: ' + studentName + ' (' + violationCount + 'x pelanggaran)';
        document.getElementById('schoolUnblockReasonPrev').value = blockReason || 'Melebihi batas maksimal pelanggaran';
        document.getElementById('schoolUnblockReasonInput').value = '';

        if (!schoolUnblockModalInstance) {
            schoolUnblockModalInstance = new bootstrap.Modal(document.getElementById('schoolUnblockModal'));
        }
        schoolUnblockModalInstance.show();
    }
</script>
@endpush
