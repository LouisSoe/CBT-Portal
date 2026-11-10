@extends('layouts.app')

@section('title', 'Token Saya')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Token Saya</h1>
            <p class="text-secondary mb-0">Riwayat pembelian token kelas dan masa berlakunya.</p>
        </div>

        <a href="{{ route('plans.index') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center flex-shrink-0">
            <i class="bi bi-cart-plus fs-5 me-2"></i> Beli Token
        </a>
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
            <div class="card border-0 rounded-4 shadow-sm-custom mb-4" style="background: linear-gradient(135deg, #1a3375 0%, #255AF5 100%);">
                <div class="card-body p-4 text-white">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="text-uppercase" style="font-size: .7rem; letter-spacing: .5px; opacity: .8;">
                                    TOKEN KELAS AKTIF SAAT INI
                                </span>
                                @if ($usableSubscriptions->count() > 1)
                                    <span class="badge bg-white bg-opacity-25 text-white fw-normal" style="font-size: .65rem;">
                                        <i class="bi bi-stack me-1"></i> {{ $usableSubscriptions->count() }} Token Aktif
                                    </span>
                                @endif
                                <span class="badge bg-white bg-opacity-25 text-white fw-normal" style="font-size: .65rem;">
                                    <i class="bi bi-people me-1"></i> {{ $item->activation_sessions_count }} Sesi Siswa
                                </span>
                            </div>
                            <div class="fw-bold text-break mb-2 font-monospace" style="font-size: 1.4rem; letter-spacing: 2px;">
                                {{ $item->token }}
                            </div>
                            <div class="small mb-1" style="opacity: .9;">
                                {{ $item->planOption?->name }} &bull;
                                berlaku hingga {{ $item->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                            @if ($item->examUrl)
                                <div class="small d-inline-flex align-items-center gap-1 mt-1 bg-white bg-opacity-25 px-2 py-1 rounded-2">
                                    <i class="bi bi-link-45deg"></i> Terikat Ujian:
                                    <strong class="text-white">{{ $item->examUrl->exam_name }}</strong>
                                </div>
                            @else
                                <div class="small d-inline-flex align-items-center gap-1 mt-1 text-warning bg-dark bg-opacity-25 px-2 py-1 rounded-2">
                                    <i class="bi bi-exclamation-circle"></i> Belum terikat ke ujian. Siswa belum bisa mengakses soal.
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            <button type="button" class="btn btn-light rounded-3 px-3 fw-semibold"
                                    onclick="copyText(@js($item->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin
                            </button>
                            @if ($item->isTokenUsable())
                                <button type="button" class="btn btn-outline-light rounded-3 px-3"
                                        onclick="openAssignExamModal(@js($item->id), @js($item->exam_url_id), @js($item->token))">
                                    <i class="bi bi-link me-1"></i> {{ $item->exam_url_id ? 'Ganti Ujian' : 'Pilih Ujian' }}
                                </button>
                            @endif
                            <a href="{{ route('subscriptions.show', $item->order_id) }}"
                               class="btn btn-outline-light rounded-3 px-3">
                                Detail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Lebih dari 1 Token Aktif untuk Ujian ini (Multi-Kelas) --}}
            <div class="card border-0 rounded-4 shadow-sm-custom mb-4 overflow-hidden" style="background: linear-gradient(135deg, #162a63 0%, #1e45b8 100%);">
                <div class="card-body p-4 text-white">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3 pb-3 border-bottom border-white border-opacity-20">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h5 class="fw-bold text-white mb-0 fs-6">
                                    <i class="bi bi-stack me-1"></i> TOKEN KELAS AKTIF ({{ $activeTokens->count() }} KELAS)
                                </h5>
                                <span class="badge bg-warning text-dark fw-semibold" style="font-size: .7rem;">
                                    Multi-Kelas
                                </span>
                            </div>
                            <p class="small text-white-50 mb-0">
                                1 Ujian yang sama dapat digunakan untuk beberapa kelas berbeda, dengan masing-masing kelas menggunakan token tersendiri.
                            </p>
                        </div>
                        @if ($selectedExam)
                            <div class="bg-white bg-opacity-10 px-3 py-1 rounded-3 small border border-white border-opacity-25">
                                <i class="bi bi-link-45deg me-1"></i>Ujian: <strong class="text-white">{{ $selectedExam->exam_name }}</strong>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($activeTokens as $idx => $item)
                            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-25 text-white">
                                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="badge bg-white text-primary fw-bold rounded-pill px-2 py-0.5" style="font-size: .7rem;">
                                                Token Kelas #{{ $idx + 1 }}
                                            </span>
                                            <span class="small text-white-50">
                                                {{ $item->planOption?->name }} &bull; berlaku hingga {{ $item->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB
                                            </span>
                                            <span class="badge bg-light bg-opacity-25 text-white fw-normal" style="font-size: .65rem;">
                                                <i class="bi bi-people me-1"></i> {{ $item->activation_sessions_count }} Siswa Aktif
                                            </span>
                                        </div>

                                        <div class="fw-bold font-monospace text-break fs-4 my-1" style="letter-spacing: 2px;">
                                            {{ $item->token }}
                                        </div>

                                        <div class="small text-white-50">
                                            Order ID: <span class="font-monospace text-white">{{ $item->order_id }}</span>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                        <button type="button" class="btn btn-light rounded-3 px-3 fw-semibold d-inline-flex align-items-center gap-1"
                                                onclick="copyText(@js($item->token), this)">
                                            <i class="bi bi-clipboard"></i> Salin Token Kelas #{{ $idx + 1 }}
                                        </button>
                                        @if ($item->isTokenUsable())
                                            <button type="button" class="btn btn-outline-light rounded-3 px-3"
                                                    onclick="openAssignExamModal(@js($item->id), @js($item->exam_url_id), @js($item->token))">
                                                <i class="bi bi-link me-1"></i> Ganti
                                            </button>
                                        @endif
                                        <a href="{{ route('subscriptions.show', $item->order_id) }}"
                                           class="btn btn-outline-light rounded-3 px-3">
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
        <div class="alert alert-warning border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
            <i class="bi bi-exclamation-triangle fs-4 flex-shrink-0"></i>
            <div class="small">
                <strong>Anda belum punya token aktif{{ $selectedExam ? ' untuk ujian ini' : '' }}.</strong>
                Beli paket terlebih dahulu agar siswa dapat masuk ujian dengan token.
            </div>
        </div>
    @endif

    {{-- Banner Rujukan Pengawasan Ujian ke Monitoring --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4 p-3 d-flex flex-row align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 p-2 bg-primary-subtle text-primary">
                <i class="bi bi-shield-check fs-3"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-1">Pengawasan Ujian (Token Pelanggaran & Token Keluar)</h6>
                <p class="text-secondary small mb-0">
                    Untuk membuat dan mengelola <strong>Token Pelanggaran</strong> dan <strong>Token Keluar</strong> siswa secara langsung saat ujian, silakan buka menu <strong>Monitoring Ujian</strong>.
                </p>
            </div>
        </div>
        <a href="{{ route('monitoring.index') }}" class="btn btn-outline-primary rounded-3 px-3 py-2 fw-semibold flex-shrink-0 d-inline-flex align-items-center gap-2">
            <i class="bi bi-activity"></i>
            <span>Buka Monitoring Ujian</span>
        </a>
    </div>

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
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0">ORDER ID</th>
                                <th class="fw-semibold border-0">PAKET</th>
                                <th class="fw-semibold border-0">TOKEN</th>
                                <th class="fw-semibold border-0">UJIAN TERIKAT</th>
                                <th class="fw-semibold border-0 text-center">SESI</th>
                                <th class="fw-semibold border-0 text-center">STATUS</th>
                                <th class="fw-semibold border-0 text-end">AKSI</th>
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
                                        <div class="text-dark small fw-semibold">{{ $subscription->planOption?->name ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            Rp {{ number_format((float) $subscription->amount, 0, ',', '.') }}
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
                        <h5 class="modal-title fw-bold text-dark">Pasangkan Ujian ke Token</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <p class="text-secondary small mb-3">
                            Pilih URL ujian yang akan dibuka saat siswa memasukkan token ini. Setiap token terikat khusus ke 1 ujian.
                        </p>

                        <div class="mb-3">
                            <label class="form-label text-secondary fw-semibold small">TOKEN</label>
                            <input type="text" class="form-control rounded-3 py-2 bg-light fw-bold" id="assignModalTokenDisplay" readonly style="font-family: 'Courier New', monospace;">
                        </div>

                        <div class="mb-3">
                            <label for="assign_exam_url_id" class="form-label text-secondary fw-semibold small">PILIH URL UJIAN</label>
                            <select name="exam_url_id" id="assign_exam_url_id" class="form-select rounded-3 py-2">
                                <option value="">-- Lepas Ujian (Belum Terhubung) --</option>
                                @foreach ($examUrls as $eu)
                                    <option value="{{ $eu->id }}">
                                        {{ $eu->exam_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">
                                Siswa yang memasukkan token ini akan diarahkan ke URL ujian tersebut.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan Hubungan</button>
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
</script>
@endpush
