@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Dashboard</h1>
            <p class="text-secondary mb-0">Kelola akun guru, monitor penggunaan token kelas, dan pantau aktivitas sistem.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold">
                <i class="bi bi-person-plus me-1"></i> Tambah Guru
            </a>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-outline-primary rounded-3 px-3 py-2 fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> Tambah Paket
            </a>
        </div>
    </div>

    {{-- Kartu statistik agregat --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-people text-primary fs-5"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">TOTAL GURU</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $stats['total_guru'] }}</h2>
                    <div class="text-muted mt-1 small" style="font-size: .75rem;">
                        <span class="text-success fw-semibold">{{ $stats['guru_aktif'] }} aktif</span> &bull;
                        <span class="text-danger fw-semibold">{{ $stats['guru_nonaktif'] }} nonaktif</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-cash-stack text-success fs-5"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">TOTAL PENDAPATAN</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</h2>
                    <div class="text-muted mt-1 small" style="font-size: .75rem;">
                        dari {{ $stats['total_subscriptions'] }} transaksi token
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-ticket-perforated text-info fs-5"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">TOKEN AKTIF SAAT INI</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $stats['active_tokens'] }}</h2>
                    <div class="text-muted mt-1 small" style="font-size: .75rem;">
                        dapat dipakai siswa sekarang
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-activity text-warning fs-5"></i>
                        <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">SESI SISWA HARI INI</span>
                    </div>
                    <h2 class="fw-bold text-dark mb-0 fs-2">{{ $stats['sesi_hari_ini'] }}</h2>
                    <div class="text-muted mt-1 small" style="font-size: .75rem;">
                        <span class="text-primary fw-semibold">{{ $stats['sesi_aktif'] }} sedang mengerjakan</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Pembelian Token Terbaru --}}
        <div class="col-12 col-xl-7">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Transaksi Token Terbaru</h5>
                        <p class="text-secondary small mb-0">Daftar transaksi dan aktivasi token terakhir.</p>
                    </div>
                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-light rounded-pill px-3">
                        Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="card-body p-4 pt-2">
                    @if ($stats['recent_subscriptions']->isEmpty())
                        <div class="text-center py-4 text-muted small">
                            Belum ada transaksi token yang tercatat.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="min-width: 540px;">
                                <thead>
                                    <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                        <th class="border-0 fw-semibold" style="min-width: 140px;">ORDER ID</th>
                                        <th class="border-0 fw-semibold" style="min-width: 140px;">GURU</th>
                                        <th class="border-0 fw-semibold" style="min-width: 140px;">PAKET</th>
                                        <th class="border-0 fw-semibold text-center" style="min-width: 90px;">STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($stats['recent_subscriptions'] as $sub)
                                        @php
                                            $badge = match ($sub->status) {
                                                'paid' => 'bg-success-subtle text-success',
                                                'pending' => 'bg-warning-subtle text-warning-emphasis',
                                                'cancelled' => 'bg-secondary-subtle text-secondary',
                                                default => 'bg-danger-subtle text-danger',
                                            };
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark small">{{ $sub->order_id }}</div>
                                                <div class="text-muted" style="font-size: .7rem;">
                                                    {{ $sub->created_at?->diffForHumans() }}
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark small">{{ $sub->user?->full_name ?? '-' }}</div>
                                                <div class="text-muted" style="font-size: .7rem;">{{ '@' . ($sub->user?->username ?? '-') }}</div>
                                            </td>
                                            <td>
                                                <div class="text-dark small">{{ $sub->planOption?->name ?? '-' }}</div>
                                                <div class="text-muted" style="font-size: .7rem;">Rp {{ number_format((float) $sub->amount, 0, ',', '.') }}</div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge rounded-pill {{ $badge }} text-uppercase" style="font-size: .65rem;">
                                                    {{ $sub->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Log Aktivitas Terbaru --}}
        <div class="col-12 col-xl-5">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0">Aktivitas Audit Terbaru</h5>
                    <p class="text-secondary small mb-0">Catatan perubahan dan aksi sistem.</p>
                </div>

                <div class="card-body p-4 pt-2">
                    @if ($stats['recent_activities']->isEmpty())
                        <div class="text-center py-4 text-muted small">
                            Belum ada log aktivitas.
                        </div>
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($stats['recent_activities'] as $act)
                                <div class="d-flex gap-3 align-items-start border-bottom pb-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-primary bg-primary-subtle flex-shrink-0"
                                         style="width: 32px; height: 32px; font-size: .85rem;">
                                        <i class="bi bi-clock-history"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="text-dark small lh-sm">{{ $act->description }}</div>
                                        <div class="text-muted mt-1" style="font-size: .7rem;">
                                            {{ $act->created_at?->diffForHumans() }} &bull; oleh {{ $act->user?->full_name ?? 'Sistem' }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
