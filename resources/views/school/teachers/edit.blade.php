@extends('layouts.app')

@section('title', 'Edit Guru - ' . $teacher->full_name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('school.teachers.index') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Guru
        </a>
        <h1 class="fw-bold text-midnight fs-3 mt-2 mb-1">Edit Akun Guru</h1>
        <p class="text-secondary mb-0">Perbarui data akun guru {{ $teacher->full_name }} di sekolah {{ $school->name ?? '' }}.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white" style="max-width: 800px;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="{{ route('school.teachers.update', $teacher) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="full_name" class="form-label text-secondary fw-semibold small">Nama Lengkap Guru</label>
                        <input type="text"
                               class="form-control rounded-3 @error('full_name') is-invalid @enderror"
                               id="full_name"
                               name="full_name"
                               value="{{ old('full_name', $teacher->full_name) }}"
                               required>
                        @error('full_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="username" class="form-label text-secondary fw-semibold small">Username</label>
                        <input type="text"
                               class="form-control rounded-3 @error('username') is-invalid @enderror"
                               id="username"
                               name="username"
                               value="{{ old('username', $teacher->username) }}"
                               required>
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label text-secondary fw-semibold small">Alamat Email</label>
                        <input type="email"
                               class="form-control rounded-3 @error('email') is-invalid @enderror"
                               id="email"
                               name="email"
                               value="{{ old('email', $teacher->email) }}"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="phone" class="form-label text-secondary fw-semibold small">Nomor WhatsApp / HP (Opsional)</label>
                        <input type="text"
                               class="form-control rounded-3 @error('phone') is-invalid @enderror"
                               id="phone"
                               name="phone"
                               value="{{ old('phone', $teacher->phone) }}">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label text-secondary fw-semibold small">
                            Password Baru <span class="text-muted fw-normal">(Kosongkan bila tidak diubah)</span>
                        </label>
                        <input type="password"
                               class="form-control rounded-3 @error('password') is-invalid @enderror"
                               id="password"
                               name="password"
                               placeholder="Minimal 8 karakter">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="status" class="form-label text-secondary fw-semibold small">Status Akun</label>
                        <select class="form-select rounded-3 @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="active" {{ old('status', $teacher->status) === 'active' ? 'selected' : '' }}>Aktif (Dapat Login)</option>
                            <option value="inactive" {{ old('status', $teacher->status) === 'inactive' ? 'selected' : '' }}>Nonaktif (Ditangguhkan)</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('school.teachers.index') }}" class="btn btn-light rounded-3 px-4">Batal</a>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Perbarui Guru
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

