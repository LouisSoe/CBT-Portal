@extends('layouts.app')

@section('title', 'Detail Pembayaran Top-up')

@php
    $statusMeta = [
        'pending' => ['label' => 'Menunggu Pembayaran', 'badge' => 'bg-warning-subtle text-warning-emphasis', 'icon' => 'bi-hourglass-split'],
        'paid' => ['label' => 'Lunas', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'failed' => ['label' => 'Gagal / Kedaluwarsa', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-x-circle'],
        'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-slash-circle'],
    ][$addon->status] ?? ['label' => strtoupper($addon->status), 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-question-circle'];

    $metode = $paymentMethods[$addon->payment_method]['label'] ?? $addon->payment_method;
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('subscriptions.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Kembali ke token saya
        </a>
        <h1 class="fw-bold text-midnight fs-3 mb-1">Detail Pembayaran Top-Up</h1>
        <p class="text-secondary mb-0">
            Nomor Pesanan Top-up: <span class="fw-semibold text-dark">{{ $addon->order_id }}</span>
        </p>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">STATUS PEMBAYARAN</h6>
                        <span class="badge rounded-pill {{ $statusMeta['badge'] }} px-3 py-2">
                            <i class="bi {{ $statusMeta['icon'] }} me-1"></i>{{ $statusMeta['label'] }}
                        </span>
                    </div>

                    @if ($addon->status === 'pending')
                        @if ($addon->va_number)
                            <div class="border rounded-3 p-3 mb-3" style="background-color: #f8faff; border-color: #c7d7ff !important;">
                                <div class="text-secondary small mb-1">Nomor Virtual Account Midtrans</div>
                                <div class="d-flex justify-content-between align-items-center gap-3">
                                    <span class="fw-bold text-dark font-monospace" style="font-size: 1.5rem; letter-spacing: 2px;">
                                        {{ $addon->va_number }}
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 flex-shrink-0"
                                            onclick="copyText(@js($addon->va_number), this)">
                                        <i class="bi bi-clipboard me-1"></i> Salin
                                    </button>
                                </div>
                                <div class="text-muted small mt-2">Bank: {{ $metode }}</div>
                            </div>
                        @endif

                        <div class="alert alert-warning border-0 rounded-3 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Selesaikan pembayaran tepat sebesar
                            <strong>Rp {{ number_format((float) $addon->amount, 0, ',', '.') }}</strong>,
                            lalu tekan tombol <strong>Cek Status Pembayaran</strong> di bawah. Kuota dan waktu token akan otomatis diperbarui.
                        </div>

                        <form method="POST" action="{{ route('subscriptions.addons.check-status', $addon->order_id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                                <i class="bi bi-search me-1"></i> Cek Status Pembayaran
                            </button>
                        </form>
                    @elseif ($addon->status === 'paid')
                        <div class="alert alert-success border-0 rounded-3 small mb-0">
                            <i class="bi bi-check-circle me-1"></i>
                            <strong>Pembayaran berhasil diverifikasi!</strong> Paket top-up telah aktif pada token ujian Anda.
                        </div>
                    @else
                        <div class="alert alert-danger border-0 rounded-3 small mb-0">
                            <i class="bi bi-x-circle me-1"></i>
                            Pesanan top-up ini dibatalkan atau kedaluwarsa. Silakan lakukan pemesanan ulang.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                <div class="card-body p-4">
                    <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">RINCIAN TOP-UP</h6>

                    @if ($addon->extra_minutes > 0)
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary"><i class="bi bi-clock-history me-1 text-primary"></i> Tambahan Durasi</span>
                            <span class="fw-semibold text-dark">+{{ $addon->extra_minutes }} Menit</span>
                        </div>
                    @endif

                    @if ($addon->type === 'upgrade_unlimited' || str_contains(strtolower($addon->notes ?? ''), 'unlimited'))
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary"><i class="bi bi-people-fill me-1 text-success"></i> Tambahan Kuota</span>
                            <span class="fw-semibold text-success">Upgrade Siswa Unlimited</span>
                        </div>
                    @elseif ($addon->extra_students > 0)
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary"><i class="bi bi-people me-1 text-success"></i> Tambahan Kuota</span>
                            <span class="fw-semibold text-dark">+{{ $addon->extra_students }} Siswa</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Metode pembayaran</span>
                        <span class="fw-semibold text-dark">{{ $metode }}</span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Waktu Pemesanan</span>
                        <span class="fw-semibold text-dark">{{ $addon->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>

                    @if ($addon->paid_at)
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-secondary">Waktu Lunas</span>
                            <span class="fw-semibold text-dark">{{ $addon->paid_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                    @endif

                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">Total Pembayaran</span>
                        <span class="fw-bold text-primary fs-5">
                            Rp {{ number_format((float) $addon->amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
                <div class="card-body p-4">
                    <h6 class="text-secondary fw-semibold small mb-3" style="letter-spacing: .5px;">TOKEN KELAS TERKAIT</h6>

                    <div class="border rounded-3 p-3 mb-3" style="background-color: #f8faff; border-color: #c7d7ff !important;">
                        <div class="text-secondary small fw-semibold mb-1">
                            <i class="bi bi-key me-1"></i>KODE TOKEN
                        </div>
                        <div class="fw-bold text-dark text-break font-monospace fs-5" style="letter-spacing: 1.5px;">
                            {{ $subscription->token }}
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 mt-3"
                                onclick="copyText(@js($subscription->token), this)">
                            <i class="bi bi-clipboard me-1"></i> Salin Token
                        </button>
                    </div>

                    <div class="small text-secondary mb-2">
                        Paket Dasar: <strong class="text-dark">{{ $subscription->planOption?->name ?? 'Paket Ujian' }}</strong>
                    </div>

                    <div class="small text-secondary mb-2">
                        Kapasitas Siswa Saat Ini: <strong class="text-dark">{{ $subscription->quotaLabel() }}</strong>
                    </div>

                    <div class="small text-secondary mb-3">
                        Berlaku Hingga:
                        <strong class="text-dark">{{ $subscription->token_expired_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</strong>
                    </div>

                    <div class="p-3 rounded-3 bg-light border small text-secondary">
                        <i class="bi bi-shield-check text-success me-1"></i>
                        Token siswa tetap sama. Setelah pembayaran lunas, durasi dan kapasitas langsung bertambah secara instan.
                    </div>

                    <div class="mt-3">
                        <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary w-100 rounded-3">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat Transaksi
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function copyText(text, btn) {
        if (!text) return;
        const originalHtml = btn.innerHTML;
        const done = () => {
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
            btn.classList.add('btn-success');
            btn.classList.remove('btn-outline-primary');
            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-primary');
            }, 2000);
        };

        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(done).catch(() => alert('Gagal menyalin.'));
        } else {
            alert('Browser tidak mendukung penyalinan otomatis.');
        }
    }
</script>
@endpush
