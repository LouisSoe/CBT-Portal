@extends('layouts.app')

@section('title', 'Beli Token')

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-midnight fs-3 mb-1">Beli Token Kelas</h1>
        <p class="text-secondary mb-0">
            Satu token berlaku untuk <strong>satu kelas</strong> dan dapat dipakai bersama oleh seluruh siswa.
        </p>
    </div>

    <div class="alert alert-info border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0"></i>
        <div class="small">
            <strong>Harga tetap per kelas.</strong>
            Tidak ada batas jumlah siswa dan tidak ada biaya per siswa &mdash; token bebas dipakai
            selama masa berlakunya belum habis. Setelah membayar, Anda bisa
            <a href="{{ route('exam-urls.index') }}" class="alert-link">mengatur URL ujian</a> kapan saja.
        </div>
    </div>

    @if ($plans->isEmpty())
        <div class="card border-0 rounded-4 shadow-sm-custom bg-white text-center p-5">
            <i class="bi bi-inbox text-secondary" style="font-size: 2.5rem;"></i>
            <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada paket tersedia</h6>
            <p class="text-secondary small mb-0">Hubungi administrator untuk mengaktifkan paket.</p>
        </div>
    @else
        <div class="row g-4">
            @foreach ($plans as $plan)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100 hover-lift transition-all">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="badge rounded-pill text-primary" style="background-color: #e7edff;">
                                    <i class="bi bi-clock me-1"></i>{{ $plan->duration_hours }} jam
                                </span>
                                <i class="bi bi-ticket-perforated text-primary fs-3"></i>
                            </div>

                            <h5 class="fw-bold text-dark mb-1">{{ $plan->name }}</h5>
                            <p class="text-secondary small mb-4">{{ $plan->description }}</p>

                            <div class="mt-auto">
                                <div class="d-flex align-items-baseline gap-1 mb-1">
                                    <span class="fw-bold text-dark" style="font-size: 1.6rem;">
                                        Rp {{ number_format((float) $plan->price, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="text-muted mb-3" style="font-size: .75rem;">
                                    untuk 1 kelas &bull; sekali bayar
                                </div>

                                <a href="{{ route('subscriptions.checkout', $plan) }}"
                                   class="btn btn-primary w-100 rounded-3 fw-semibold py-2">
                                    Beli Token
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
