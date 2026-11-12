@extends('layouts.app')

@section('title', 'Kelola Guru & Pengguna')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Kelola Guru & Pengguna</h1>
            <p class="text-secondary mb-0">Daftar seluruh akun guru dan administrator di portal CBT Edupongo.</p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-person-plus fs-5 me-2"></i> Tambah Guru
        </a>
    </div>

    {{-- Filter bar --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               class="form-control bg-light border-0"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari nama, username, email, atau HP...">
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="status" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <select name="role" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Role</option>
                        <option value="teacher" {{ ($filters['role'] ?? '') === 'teacher' ? 'selected' : '' }}>Guru (Teacher)</option>
                        <option value="school" {{ ($filters['role'] ?? '') === 'school' ? 'selected' : '' }}>Admin Sekolah (School)</option>
                        <option value="admin" {{ ($filters['role'] ?? '') === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Filter</button>
                    @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['role']))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-light rounded-3" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Pengguna --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($users->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-people text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Tidak ada data guru/pengguna</h6>
                    <p class="text-secondary small mb-3">Tidak ada akun yang sesuai dengan kriteria filter Anda.</p>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light rounded-3 px-4">
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 800px;">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0" style="min-width: 200px;">NAMA & USERNAME</th>
                                <th class="fw-semibold border-0" style="min-width: 180px;">KONTAK</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">ROLE</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 130px;">DATA</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 110px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $u)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width: 38px; height: 38px; background-color: {{ $u->isAdmin() ? '#255AF5' : '#0B1437' }};">
                                                {{ strtoupper(substr($u->full_name, 0, 1)) }}
                                            </div>
                                            <div class="lh-sm">
                                                <div class="fw-semibold text-dark">{{ $u->full_name }}</div>
                                                <div class="text-muted small">{{ '@' . $u->username }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="small text-dark">{{ $u->email }}</div>
                                        <div class="text-muted" style="font-size: .75rem;">{{ $u->phone }}</div>
                                    </td>

                                    <td class="text-center">
                                        @if ($u->isSchoolAdmin())
                                            <span class="badge rounded-pill bg-info-subtle text-info fw-semibold text-uppercase" style="font-size: .68rem;">
                                                School
                                            </span>
                                        @elseif ($u->isAdmin())
                                            <span class="badge rounded-pill bg-primary-subtle text-primary fw-semibold text-uppercase" style="font-size: .68rem;">
                                                Admin
                                            </span>
                                        @else
                                            <span class="badge rounded-pill bg-light text-dark fw-semibold text-uppercase" style="font-size: .68rem;">
                                                Teacher
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @if ($u->status === 'active')
                                            <span class="badge rounded-pill bg-success-subtle text-success fw-semibold" style="font-size: .68rem;">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge rounded-pill bg-danger-subtle text-danger fw-semibold" style="font-size: .68rem;">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="badge bg-light text-secondary me-1" title="Jumlah token dipesan">
                                            <i class="bi bi-ticket me-1"></i>{{ $u->subscriptions_count }}
                                        </span>
                                        <span class="badge bg-light text-secondary" title="Jumlah URL ujian">
                                            <i class="bi bi-link-45deg me-1"></i>{{ $u->exam_urls_count }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.users.edit', $u) }}"
                                               class="btn btn-sm btn-light rounded-3 text-secondary"
                                               title="Edit akun">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            @if ($u->id !== auth()->id())
                                                @if ($u->status === 'active')
                                                    <form method="POST" action="{{ route('admin.users.deactivate', $u) }}" class="d-inline"
                                                          onsubmit="return confirm('Nonaktifkan akun {{ $u->full_name }}? Guru tidak akan bisa login.');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-light rounded-3 text-danger" title="Nonaktifkan akun">
                                                            <i class="bi bi-person-x"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.users.activate', $u) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-light rounded-3 text-success" title="Aktifkan akun">
                                                            <i class="bi bi-person-check"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
