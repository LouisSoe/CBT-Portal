@extends('layouts.app')

@section('title', 'Kampanye Promosi')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Kampanye Promosi & Trial</h1>
            <p class="text-secondary mb-0">Kelola program promosi token gratis, batas waktu kampanye, dan kuota pendaftar.</p>
        </div>

        <a href="{{ route('admin.campaigns.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-plus-circle fs-5 me-2"></i> Buat Kampanye Baru
        </a>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($campaigns->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-megaphone text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada kampanye promosi</h6>
                    <p class="text-secondary small mb-3">Buat kampanye promosi untuk menarik pendaftaran guru baru.</p>
                    <a href="{{ route('admin.campaigns.create') }}" class="btn btn-primary rounded-3 px-4">
                        Buat Kampanye Pertama
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 820px;">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0" style="min-width: 220px;">KAMPANYE</th>
                                <th class="fw-semibold border-0" style="min-width: 150px;">HADIAH TOKEN</th>
                                <th class="fw-semibold border-0" style="min-width: 170px;">PERIODE AKTIF</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 100px;">KLAIM GURU</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 90px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaigns as $c)
                                @php $badge = $c->statusBadge(); @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-dark font-monospace border px-2 py-1">
                                                {{ $c->code }}
                                            </span>
                                            <div class="fw-bold text-dark">{{ $c->name }}</div>
                                        </div>
                                        <div class="text-muted small mt-1" style="max-width: 24rem;">
                                            {{ $c->banner_message ?: ($c->description ?? 'Tidak ada pesan banner.') }}
                                        </div>
                                    </td>

                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-clock me-1 text-primary"></i>{{ $c->duration_hours }} Jam Ujian
                                        </div>
                                        <div class="text-muted small">
                                            <i class="bi bi-people me-1"></i>Maks. {{ $c->max_students }} Siswa
                                        </div>
                                    </td>

                                    <td>
                                        @if ($c->starts_at || $c->ends_at)
                                            <div class="small text-dark fw-medium">
                                                {{ $c->starts_at ? $c->starts_at->translatedFormat('d M Y') : 'Kapan saja' }}
                                                &mdash;
                                                {{ $c->ends_at ? $c->ends_at->translatedFormat('d M Y, H:i') : 'Tanpa batas akhir' }}
                                            </div>
                                            @if ($c->ends_at && now()->lte($c->ends_at) && $c->is_active)
                                                <div class="text-muted" style="font-size: .7rem;">
                                                    Sisa {{ now()->diffForHumans($c->ends_at, true) }} lagi
                                                </div>
                                            @endif
                                        @else
                                            <span class="badge bg-light text-secondary">Selalu Aktif</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <div class="fw-bold text-dark fs-6">{{ $c->claimed_count }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            {{ $c->max_claims ? 'dari maks. ' . $c->max_claims : 'tanpa batas kuota' }}
                                        </div>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $badge['badge'] }} fw-semibold px-3 py-2" style="font-size: .7rem;">
                                            <i class="bi {{ $badge['icon'] }} me-1"></i>{{ $badge['label'] }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            {{-- Toggle Aktif / Nonaktif --}}
                                            <form method="POST" action="{{ route('admin.campaigns.toggle', $c) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-light rounded-3 text-secondary"
                                                        title="{{ $c->is_active ? 'Nonaktifkan Promo' : 'Aktifkan Promo' }}">
                                                    <i class="bi {{ $c->is_active ? 'bi-toggle-on text-success fs-5' : 'bi-toggle-off text-muted fs-5' }}"></i>
                                                </button>
                                            </form>

                                            {{-- Edit --}}
                                            <a href="{{ route('admin.campaigns.edit', $c) }}"
                                               class="btn btn-sm btn-light rounded-3 text-secondary"
                                               title="Edit kampanye">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            {{-- Hapus --}}
                                            <form method="POST" action="{{ route('admin.campaigns.destroy', $c) }}" class="d-inline"
                                                  onsubmit="return confirm('Hapus atau nonaktifkan kampanye {{ $c->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light rounded-3 text-danger" title="Hapus kampanye">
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
