@extends('layouts.app')

@section('title', 'Bank URL Ujian - ' . ($school->name ?? 'Sekolah'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2.5 py-1.5 rounded-pill small">
                    <i class="bi bi-building me-1"></i> {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Bank URL Ujian Sekolah</h1>
            <p class="text-secondary mb-0">Daftar tautan soal ujian terpusat tingkat sekolah yang dapat ditugaskan ke jadwal ujian bersama.</p>
        </div>

        <a href="{{ route('school.exam-urls.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-plus-lg fs-5 me-2"></i> Tambah URL Ujian
        </a>
    </div>

    {{-- Tabel URL Ujian --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-0">
            @if ($examUrls->isEmpty())
                <div class="text-center py-5">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3 text-muted">
                        <i class="bi bi-link-45deg fs-1"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Bank URL ujian masih kosong</h5>
                    <p class="text-muted small mb-3">Tambahkan URL ujian sekolah (Google Form, Quizizz, dsb) untuk digunakan pada jadwal ujian.</p>
                    <a href="{{ route('school.exam-urls.create') }}" class="btn btn-sm btn-primary rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Tambah URL Baru
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0" style="min-width: 780px;">
                        <thead class="bg-light">
                            <tr class="text-secondary small fw-semibold">
                                <th class="ps-4 py-3" style="min-width: 180px;">NAMA UJIAN</th>
                                <th class="py-3" style="min-width: 220px;">URL TUJUAN</th>
                                <th class="py-3 text-center" style="min-width: 150px;">BATAS PELANGGARAN</th>
                                <th class="py-3" style="min-width: 150px;">DITAMBAHKAN OLEH</th>
                                <th class="pe-4 py-3 text-end" style="min-width: 90px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($examUrls as $url)
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark">{{ $url->exam_name }}</div>
                                        @if ($url->notes)
                                            <div class="text-muted small">{{ $url->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        <a href="{{ $url->url }}" target="_blank" rel="noopener noreferrer" class="text-truncate d-inline-block text-primary small text-decoration-none" style="max-width: 280px;">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> {{ $url->url }}
                                        </a>
                                    </td>
                                    <td class="py-3 text-center">
                                        @if ($url->hasViolationLimit())
                                            <span class="badge bg-danger-subtle text-danger px-2.5 py-1 rounded-pill" title="Toleransi {{ $url->max_violations }}x token (ke-{{ $url->max_violations + 1 }} diblokir)">
                                                <i class="bi bi-shield-exclamation me-1"></i> Toleransi {{ $url->max_violations }}x (ke-{{ $url->max_violations + 1 }} Blokir)
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 rounded-pill">
                                                Tanpa Batas
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 small text-muted">
                                        {{ $url->user?->full_name ?? 'Admin Sekolah' }}
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('school.exam-urls.edit', $url) }}" class="btn btn-sm btn-light rounded-2" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="{{ route('school.exam-urls.destroy', $url) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus URL ujian ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus">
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

                @if ($examUrls->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $examUrls->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection

