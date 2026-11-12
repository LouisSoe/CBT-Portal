@extends('layouts.app')

@section('title', 'Beli Token')

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-midnight fs-3 mb-1">Beli Token Kelas</h1>
        <p class="text-secondary mb-0">
            Satu token berlaku untuk <strong>satu kelas</strong> dan dapat dipakai bersama oleh seluruh siswa.
        </p>
    </div>

    @if (request()->filled('date'))
        <div class="alert alert-primary border-0 rounded-3 shadow-sm-custom d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-calendar-event fs-5 text-primary"></i>
                <div>
                    Menjadwalkan ujian untuk tanggal:
                    <strong>{{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l, d F Y') }}</strong>
                </div>
            </div>
            <a href="{{ route('plans.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                Reset Tanggal
            </a>
        </div>
    @endif

    <div class="alert alert-info border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0"></i>
        <div class="small">
            <strong>Harga tetap per kelas.</strong>
            Token dapat langsung dipasangkan ke jadwal dan URL ujian (Google Forms, Quizizz, LMS, dll).
            Pilih kapasitas siswa dan durasi yang sesuai dengan kebutuhan kelas Anda.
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
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge rounded-pill text-primary" style="background-color: #e7edff;">
                                        <i class="bi bi-clock me-1"></i>{{ $plan->duration_hours }} jam
                                    </span>
                                    <span class="badge rounded-pill text-success" style="background-color: #e6f7ec;">
                                        <i class="bi bi-people me-1"></i>{{ $plan->quotaLabel() }}
                                    </span>
                                </div>
                                <i class="bi bi-ticket-perforated text-primary fs-3"></i>
                            </div>

                            @if($plan->isAnnualSchool())
                                <span class="badge bg-warning-subtle text-warning-emphasis mb-2 align-self-start border border-warning-subtle">
                                    <i class="bi bi-building me-1"></i> Lisensi Sekolah (Dana BOS)
                                </span>
                            @endif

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

                                <a href="{{ route('subscriptions.checkout', array_merge(['plan' => $plan], request()->filled('date') ? ['date' => request('date')] : [])) }}"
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
