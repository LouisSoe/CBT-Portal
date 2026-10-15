@extends('layouts.app')

@section('title', 'Edit Paket — ' . $plan->name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.plans.index') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Paket
        </a>
        <h1 class="fw-bold text-midnight fs-3 mt-2 mb-1">Edit Paket Langganan</h1>
        <p class="text-secondary mb-0">Perbarui nama, durasi, harga, atau status aktif paket {{ $plan->name }}.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white" style="max-width: 700px;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="{{ route('admin.plans.update', $plan) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label text-secondary fw-semibold small">Nama Paket</label>
                    <input type="text"
                           class="form-control rounded-3 @error('name') is-invalid @enderror"
                           id="name"
                           name="name"
                           value="{{ old('name', $plan->name) }}"
                           required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="duration_hours" class="form-label text-secondary fw-semibold small">Durasi Aktif (Jam)</label>
                        <input type="number"
                               min="1"
                               class="form-control rounded-3 @error('duration_hours') is-invalid @enderror"
                               id="duration_hours"
                               name="duration_hours"
                               value="{{ old('duration_hours', $plan->duration_hours) }}"
                               required>
                        <div class="form-text" style="font-size: .75rem;">Masa berlaku token setelah pembayaran lunas.</div>
                        @error('duration_hours')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="price" class="form-label text-secondary fw-semibold small">Tarif / Harga (Rp)</label>
                        <input type="number"
                               min="0"
                               step="1000"
                               class="form-control rounded-3 @error('price') is-invalid @enderror"
                               id="price"
                               name="price"
                               value="{{ old('price', (int) $plan->price) }}"
                               required>
                        <div class="form-text" style="font-size: .75rem;">Harga tetap per kelas (bukan per siswa).</div>
                        @error('price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label text-secondary fw-semibold small">Deskripsi (Opsional)</label>
                    <textarea class="form-control rounded-3 @error('description') is-invalid @enderror"
                              id="description"
                              name="description"
                              rows="3">{{ old('description', $plan->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="is_active"
                               name="is_active"
                               value="1"
                               {{ old('is_active', $plan->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                        <label class="form-check-label text-dark fw-semibold small" for="is_active">
                            Paket Aktif (Tampil di menu Beli Token guru)
                        </label>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold">
                        Perbarui Paket
                    </button>
                    <a href="{{ route('admin.plans.index') }}" class="btn btn-light rounded-3 px-4 py-2">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
