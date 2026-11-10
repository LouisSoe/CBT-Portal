@extends('layouts.app')

@section('title', 'Detail Pesanan - ' . ($subscription->order_id))

@php
    $statusMeta = [
        'pending' => ['label' => 'Menunggu Pembayaran', 'badge' => 'bg-warning-subtle text-warning-emphasis', 'icon' => 'bi-hourglass-split'],
        'paid' => ['label' => 'Lunas', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'failed' => ['label' => 'Gagal / Kedaluwarsa', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-x-circle'],
        'expired' => ['label' => 'Kedaluwarsa', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-x-circle'],
        'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-slash-circle'],
    ][$subscription->status] ?? ['label' => strtoupper($subscription->status), 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-question-circle'];

    $metode = $paymentMethods[$subscription->payment_method]['label'] ?? $subscription->payment_method;
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('school.subscriptions.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Kembali ke token saya
        </a>
        <h1 class="fw-bold text-midnight fs-3 mb-1">Detail Pesanan</h1>
        <p class="text-secondary mb-0">
            Order ID: <span class="fw-semibold text-dark">{{ $subscription->order_id }}</span>
        </p>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">STATUS PESANAN</h6>
                        <span class="badge rounded-pill {{ $statusMeta['badge'] }} px-3 py-2">
                            <i class="bi {{ $statusMeta['icon'] }} me-1"></i>{{ $statusMeta['label'] }}
                        </span>
                    </div>

                    @if ($subscription->status === 'pending')
                        @if ($subscription->va_number)
                            <div class="border rounded-3 p-3 mb-3" style="background-color: #f8faff; border-color: #c7d7ff !important;">
                                <div class="text-secondary small mb-1">Nomor Virtual Account</div>
                                <div class="d-flex justify-content-between align-items-center gap-3">
                                    <span class="fw-bold text-dark" style="font-size: 1.5rem; letter-spacing: 2px;">
                                        {{ $subscription->va_number }}
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 flex-shrink-0"
                                            onclick="copyText(@js($subscription->va_number), this)">
                                        <i class="bi bi-clipboard me-1"></i> Salin
                                    </button>
                                </div>
                                <div class="text-muted small mt-2">Metode: {{ $metode }}</div>
                            </div>
                        @endif

                        <div class="alert alert-warning border-0 rounded-3 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Selesaikan pembayaran sebesar
                            <strong>Rp {{ number_format((float) $subscription->amount, 0, ',', '.') }}</strong>,
                            lalu tekan tombol <strong>Cek Status Pembayaran</strong> di bawah.
                        </div>

                        <form method="POST" action="{{ route('school.subscriptions.check-status', $subscription->order_id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                                <i class="bi bi-search me-1"></i> Cek Status Pembayaran
                            </button>
                        </form>
                    @elseif ($subscription->status === 'paid')
                        <div class="alert alert-success border-0 rounded-3 small mb-0">
                            <i class="bi bi-check-circle me-1"></i>
                            Pembayaran diterima. Token kelas sudah aktif dan dapat diassign ke guru.
                        </div>
                    @else
                        <div class="alert alert-danger border-0 rounded-3 small mb-0">
                            <i class="bi bi-x-circle me-1"></i>
                            Pesanan ini tidak dapat diselesaikan. Silakan buat pesanan baru.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                <div class="card-body p-4">
                    <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">RINCIAN</h6>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Paket</span>
                        <span class="fw-semibold text-dark">{{ $subscription->planOption?->name ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Durasi akses</span>
                        <span class="fw-semibold text-dark">{{ $subscription->planOption?->duration_hours ?? '-' }} jam</span>
                    </div>
                    @if ($subscription->scheduled_start_at)
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Jadwal Ujian</span>
                            <span class="fw-semibold text-dark text-end">
                                {{ $subscription->scheduled_start_at->translatedFormat('d M Y') }}<br>
                                <span class="text-primary">{{ $subscription->scheduled_start_at->format('H:i') }} - {{ $subscription->scheduled_end_at?->format('H:i') ?? '-' }} WIB</span>
                            </span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Metode pembayaran</span>
                        <span class="fw-semibold text-dark">{{ $metode }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Dibuat</span>
                        <span class="fw-semibold text-dark">{{ $subscription->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                    @if ($subscription->paid_at)
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Dibayar</span>
                            <span class="fw-semibold text-dark">{{ $subscription->paid_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    @endif
                    <hr class="my-3">
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold text-dark">Total</span>
                        <span class="fw-bold text-primary">
                            Rp {{ number_format((float) $subscription->amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                <div class="card-body p-4">
                    <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">TOKEN KELAS</h6>

                    @if ($subscription->isTokenUsable())
                        <div class="border rounded-3 p-3 mb-3" style="background-color: #f0fdf6; border-color: #a7e8c4 !important;">
                            <div class="text-success small fw-semibold mb-1">
                                <i class="bi bi-key me-1"></i>TOKEN AKTIF
                            </div>
                            <div class="fw-bold text-dark text-break" style="font-family: 'Courier New', monospace; letter-spacing: 1.5px;">
                                {{ $subscription->token }}
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-3 px-3 mt-3"
                                    onclick="copyText(@js($subscription->token), this)">
                                <i class="bi bi-clipboard me-1"></i> Salin Token
                            </button>
                        </div>

                        <div class="small text-secondary mb-2">
                            Berlaku hingga
                            <strong class="text-dark">{{ $subscription->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB</strong>
                        </div>

                        @if ($subscription->assignedTo)
                            <div class="alert alert-primary border-0 rounded-3 small mb-3">
                                <i class="bi bi-person-check me-1"></i>
                                Diassign ke guru: <strong>{{ $subscription->assignedTo->full_name }}</strong>
                            </div>
                        @else
                            <div class="alert alert-warning border-0 rounded-3 small mb-3">
                                <i class="bi bi-exclamation-circle me-1"></i>
                                Token belum diassign ke guru. Silakan buka halaman <a href="{{ route('school.subscriptions.index') }}" class="alert-link">Token Guru</a> untuk mengassign ke guru yang diinginkan.
                            </div>
                        @endif

                        <div class="alert alert-light border rounded-3 small mb-0">
                            <i class="bi bi-people me-1"></i>
                            Setelah token diassign ke guru, siswa guru tersebut dapat masuk ke ujian menggunakan token ini.
                        </div>
                    @elseif ($subscription->status === 'paid')
                        <div class="alert alert-danger border-0 rounded-3 small mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Token sudah kedaluwarsa. Beli paket baru untuk melanjutkan.
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="bi bi-key text-secondary" style="font-size: 2rem;"></i>
                            <p class="text-secondary small mt-3 mb-0">
                                Token akan muncul di sini setelah pembayaran dikonfirmasi.
                            </p>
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

