@extends('layouts.app')

@section('title', 'Kelola Guru - ' . ($school->name ?? 'Sekolah'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2.5 py-1.5 rounded-pill small">
                    <i class="bi bi-building me-1"></i> {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Daftar Guru Sekolah</h1>
            <p class="text-secondary mb-0">Kelola akun guru yang bertugas mengawasi dan menyelenggarakan ujian di sekolah ini.</p>
        </div>

        <a href="{{ route('school.teachers.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-person-plus fs-5 me-2"></i> Tambah Guru Baru
        </a>
    </div>

    {{-- Filter bar --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('school.teachers.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               class="form-control bg-light border-0"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari nama, username, email, atau HP guru...">
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="status" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Cari</button>
                    @if (!empty($filters['search']) || !empty($filters['status']))
                        <a href="{{ route('school.teachers.index') }}" class="btn btn-light rounded-3" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Guru --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-0">
            @if ($teachers->isEmpty())
                <div class="text-center py-5">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3 text-muted">
                        <i class="bi bi-people fs-1"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Belum ada guru terdaftar</h5>
                    <p class="text-muted small mb-3">Klik tombol "Tambah Guru Baru" untuk mendaftarkan akun guru di sekolah Anda.</p>
                    <a href="{{ route('school.teachers.create') }}" class="btn btn-sm btn-primary rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Guru
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0" style="min-width: 720px;">
                        <thead class="bg-light">
                            <tr class="text-secondary small fw-semibold">
                                <th class="ps-4 py-3" style="min-width: 180px;">GURU</th>
                                <th class="py-3" style="min-width: 160px;">KONTAK</th>
                                <th class="py-3" style="min-width: 140px;">URL UJIAN</th>
                                <th class="py-3" style="min-width: 90px;">STATUS</th>
                                <th class="pe-4 py-3 text-end" style="min-width: 110px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($teachers as $teacher)
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width: 42px; height: 42px; background-color: #255AF5;">
                                                {{ strtoupper(substr($teacher->full_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $teacher->full_name }}</div>
                                                <div class="text-muted small">@<span>{{ $teacher->username }}</span></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="small text-dark">{{ $teacher->email }}</div>
                                        <div class="small text-muted">{{ $teacher->phone ?: '-' }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span class="badge bg-light text-dark border fw-medium px-2 py-1">
                                            <i class="bi bi-link-45deg me-1"></i> {{ $teacher->exam_urls_count }} URL
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        @if ($teacher->status === 'active')
                                            <span class="badge bg-success-subtle text-success px-2 py-1 rounded-pill">
                                                <i class="bi bi-check-circle me-1"></i> Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-1 rounded-pill">
                                                <i class="bi bi-slash-circle me-1"></i> Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('school.teachers.edit', $teacher) }}"
                                               class="btn btn-sm btn-light rounded-2"
                                               title="Edit Profil Guru">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form method="POST" action="{{ route('school.teachers.toggle', $teacher) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="btn btn-sm {{ $teacher->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }} rounded-2"
                                                        title="{{ $teacher->status === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                        onclick="return confirm('Apakah Anda yakin ingin {{ $teacher->status === 'active' ? 'menonaktifkan' : 'mengaktifkan' }} akun ini?')">
                                                    <i class="bi {{ $teacher->status === 'active' ? 'bi-lock' : 'bi-unlock' }}"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($teachers->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $teachers->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection

