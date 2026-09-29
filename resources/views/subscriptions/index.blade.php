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

    {{-- Token aktif utama --}}
    @if ($tokenAktif)
        <div class="card border-0 rounded-4 shadow-sm-custom mb-4" style="background: linear-gradient(135deg, #1a3375 0%, #255AF5 100%);">
            <div class="card-body p-4 text-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="text-uppercase mb-2" style="font-size: .7rem; letter-spacing: .5px; opacity: .8;">
                            TOKEN AKTIF SAAT INI
                        </div>
                        <div class="fw-bold text-break mb-2" style="font-family: 'Courier New', monospace; font-size: 1.4rem; letter-spacing: 2px;">
                            {{ $tokenAktif->token }}
                        </div>
                        <div class="small" style="opacity: .9;">
                            {{ $tokenAktif->planOption?->name }} &bull;
                            berlaku hingga {{ $tokenAktif->token_expired_at?->translatedFormat('d M Y, H:i') }} WIB
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-light rounded-3 px-3 fw-semibold"
                                onclick="copyText(@js($tokenAktif->token), this)">
                            <i class="bi bi-clipboard me-1"></i> Salin
                        </button>
                        <a href="{{ route('subscriptions.show', $tokenAktif->order_id) }}"
                           class="btn btn-outline-light rounded-3 px-3">
                            Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
            <i class="bi bi-exclamation-triangle fs-4 flex-shrink-0"></i>
            <div class="small">
                <strong>Anda belum punya token aktif.</strong>
                Beli paket terlebih dahulu agar siswa dapat masuk ujian dengan token.
            </div>
        </div>
    @endif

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

                                    <td style="max-width: 16rem;">
                                        @if ($subscription->isTokenUsable())
                                            <span class="text-dark" style="font-family: 'Courier New', monospace; font-size: .75rem;">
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
                                        <a href="{{ route('subscriptions.show', $subscription->order_id) }}"
                                           class="btn btn-sm btn-outline-secondary rounded-3 px-3">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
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
