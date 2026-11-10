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

    {{-- QUICK PROCTOR TOKENS (Token Pelanggaran & Token Keluar) --}}
    <div class="row g-4 mb-4">
        {{-- Card Violation Token --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge rounded-pill bg-danger-subtle text-danger px-3 py-1 fw-semibold">
                                <i class="bi bi-shield-exclamation me-1"></i>TOKEN PELANGGARAN
                            </span>
                            <span class="badge bg-light text-secondary border small">Rotasi 5 Menit</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Violation Token</h5>
                        <p class="text-secondary small mb-3">
                            Diberikan kepada siswa yang terkunci karena melakukan pelanggaran agar dapat melanjutkan ujian (selama belum melebihi toleransi).
                        </p>

                        <div class="p-3 rounded-3 mb-3 bg-light border border-light-subtle" id="violationTokenCard">
                            @if ($activeViolationToken && ! $activeViolationToken->isExpired())
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" id="violationActiveBox">
                                    <div>
                                        <div class="text-muted" style="font-size: .7rem; letter-spacing: .5px;">KODE TOKEN AKTIF</div>
                                        <div class="fw-bold text-danger font-monospace" style="font-size: 1.8rem; letter-spacing: 3px;" id="violationTokenDisplay">
                                           {{ $activeViolationToken->token }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-danger text-white rounded-pill px-3 py-1 mb-1 d-inline-block" id="violationTimerBadge">
                                            <i class="bi bi-clock-history me-1"></i>
                                            <span id="violationTimer">05:00</span>
                                        </span>
                                        <div class="text-muted small" style="font-size: .7rem;" id="violationUsageDisplay">
                                            Digunakan {{ $activeViolationToken->usage_count }} kali
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-2 text-muted" id="violationEmptyBox">
                                    <i class="bi bi-shield-x fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                    <span class="small" id="violationEmptyText">Belum ada token pelanggaran aktif. Klik tombol di bawah untuk membuat.</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-outline-secondary rounded-3 px-3 flex-grow-1 {{ ($activeViolationToken && ! $activeViolationToken->isExpired()) ? '' : 'd-none' }}" id="btnCopyViolation"
                                onclick="copyText(document.getElementById('violationTokenDisplay')?.textContent?.trim() || '', this)">
                            <i class="bi bi-clipboard me-1"></i> Salin Token
                        </button>
                        <form method="POST" action="{{ route('monitoring.generate-violation') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $selectedExamUrlId }}">
                            <button type="submit" class="btn btn-outline-danger rounded-3 px-3 w-100 fw-semibold" id="btnGenerateViolation">
                                <i class="bi bi-arrow-repeat me-1"></i> <span id="btnGenerateViolationText">{{ ($activeViolationToken && ! $activeViolationToken->isExpired()) ? 'Rotasi Token Baru' : 'Generate Token Pelanggaran' }}</span>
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
                                <i class="bi bi-box-arrow-right me-1"></i>TOKEN KELUAR
                            </span>
                            <span class="badge bg-light text-secondary border small">Kiosk Exit Mode</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Exit Token</h5>
                        <p class="text-secondary small mb-3">
                            Diberikan kepada siswa yang telah menyelesaikan ujian agar dapat keluar dari aplikasi mode ujian terkunci (kiosk mode).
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
                                    <span class="small">Belum ada token keluar aktif. Klik tombol di bawah untuk membuat.</span>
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
                        <form method="POST" action="{{ route('monitoring.generate-exit') }}" class="flex-grow-1">
                            @csrf
                            <input type="hidden" name="exam_url_id" value="{{ $selectedExamUrlId }}">
                            <button type="submit" class="btn btn-outline-primary rounded-3 px-3 w-100 fw-semibold">
                                <i class="bi bi-arrow-repeat me-1"></i> {{ $activeExitToken ? 'Buat Token Baru' : 'Generate Token Keluar' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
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

    {{-- Filter --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('monitoring.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <select name="status" class="form-select rounded-3" onchange="this.form.submit()">
                        <option value="">Semua status</option>
                        @foreach ($statusMeta as $value => $meta)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <select name="exam_url_id" class="form-select rounded-3" onchange="this.form.submit()">
                        <option value="">Semua ujian</option>
                        @foreach ($examUrls as $examUrl)
                            <option value="{{ $examUrl->id }}" @selected(($filter['exam_url_id'] ?? null) === $examUrl->id)>
                                {{ $examUrl->exam_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    @if (($filter['status'] ?? null) || ($filter['exam_url_id'] ?? null))
                        <a href="{{ route('monitoring.index') }}" class="btn btn-light border rounded-3 w-100">
                            <i class="bi bi-x-circle me-1"></i> Reset filter
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel sesi --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            <div id="sessionsEmpty" class="text-center py-5 {{ $sessions->isEmpty() ? '' : 'd-none' }}">
                <i class="bi bi-people text-secondary" style="font-size: 2.5rem;"></i>
                <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada siswa yang masuk</h6>
                <p class="text-secondary small mb-0">
                    Sesi akan muncul di sini setelah siswa memasukkan token di aplikasi.
                </p>
            </div>

            <div class="table-responsive {{ $sessions->isEmpty() ? 'd-none' : '' }}" id="sessionsTableWrap">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                            <th class="fw-semibold border-0">NAMA SISWA</th>
                            <th class="fw-semibold border-0">UJIAN</th>
                            <th class="fw-semibold border-0 text-center">MASUK</th>
                            <th class="fw-semibold border-0 text-center">DURASI</th>
                            <th class="fw-semibold border-0 text-center">PELANGGARAN</th>
                            <th class="fw-semibold border-0 text-center">STATUS</th>
                            <th class="fw-semibold border-0 text-end">AKSI</th>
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
                                                    class="btn btn-sm btn-outline-success rounded-3 px-2 py-1 d-inline-flex align-items-center gap-1"
                                                    title="Buka blokir siswa">
                                                <i class="bi bi-unlock"></i> Unblock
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
                btnGenText.textContent = 'Generate Token Pelanggaran Baru';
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
                btnGenText.textContent = 'Rotasi Token Baru';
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
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-3 px-2 py-1 d-inline-flex align-items-center gap-1" title="Buka blokir siswa">
                                        <i class="bi bi-unlock"></i> Unblock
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
