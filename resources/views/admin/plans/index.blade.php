@extends('layouts.app')

@section('title', 'Kelola Paket Langganan')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Kelola Paket Langganan</h1>
            <p class="text-secondary mb-0">Atur pilihan paket durasi dan tarif token kelas yang dapat dibeli oleh guru.</p>
        </div>

        <a href="{{ route('admin.plans.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-plus-circle fs-5 me-2"></i> Tambah Paket
        </a>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($plans->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-box-seam text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada paket langganan</h6>
                    <p class="text-secondary small mb-3">Buat paket baru agar guru dapat membeli token kelas.</p>
                    <a href="{{ route('admin.plans.create') }}" class="btn btn-primary rounded-3 px-4">
                        Tambah Paket Pertama
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 760px;">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0" style="min-width: 240px;">NAMA PAKET</th>
                                <th class="fw-semibold border-0" style="min-width: 110px;">DURASI</th>
                                <th class="fw-semibold border-0" style="min-width: 130px;">HARGA</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 120px;">PEMBELIAN</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 80px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plans as $p)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p->name }}</div>
                                        <div class="d-flex flex-wrap gap-1 my-1">
                                            @if ($p->isAnnualSchool())
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: .7rem;">
                                                    <i class="bi bi-building me-1"></i>Lisensi Tahunan (Dana BOS)
                                                </span>
                                            @else
                                                <span class="badge bg-primary-subtle text-primary" style="font-size: .7rem;">
                                                    <i class="bi bi-ticket-perforated me-1"></i>One-Time (Per Kelas)
                                                </span>
                                            @endif
                                            <span class="badge bg-light text-secondary border" style="font-size: .7rem;">
                                                <i class="bi bi-people me-1"></i>{{ $p->quotaLabel() }}
                                            </span>
                                        </div>
                                        <div class="text-muted small">{{ $p->description ?? 'Tidak ada deskripsi.' }}</div>
                                    </td>

                                    <td>
                                        <span class="badge bg-light text-dark fw-semibold">
                                            <i class="bi bi-clock me-1"></i>{{ $p->duration_hours }} Jam
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-bold text-dark">
                                            Rp {{ number_format((float) $p->price, 0, ',', '.') }}
                                        </div>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-secondary fw-semibold">
                                            {{ $p->subscriptions_count }} kali dibeli
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        @if ($p->is_active)
                                            <span class="badge rounded-pill bg-success-subtle text-success fw-semibold" style="font-size: .68rem;">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary fw-semibold" style="font-size: .68rem;">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.plans.edit', $p) }}"
                                               class="btn btn-sm btn-light rounded-3 text-secondary"
                                               title="Edit paket">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form method="POST" action="{{ route('admin.plans.destroy', $p) }}" class="d-inline"
                                                  onsubmit="return confirm('Hapus paket {{ $p->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light rounded-3 text-danger" title="Hapus paket">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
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
