@extends('layouts.app')

@section('title', 'Tambah Paket Langganan')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.plans.index') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Paket
        </a>
        <h1 class="fw-bold text-midnight fs-3 mt-2 mb-1">Tambah Paket Langganan</h1>
        <p class="text-secondary mb-0">Buat paket baru untuk pembelian token kelas oleh guru.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white" style="max-width: 700px;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="{{ route('admin.plans.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label text-secondary fw-semibold small">Nama Paket</label>
                    <input type="text"
                           class="form-control rounded-3 @error('name') is-invalid @enderror"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           placeholder="Contoh: Paket 1 Hari (24 Jam)"
                           required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="billing_type" class="form-label text-secondary fw-semibold small">Tipe Penagihan</label>
                        <select class="form-select rounded-3 @error('billing_type') is-invalid @enderror"
                                id="billing_type"
                                name="billing_type">
                            <option value="one_time" {{ old('billing_type', 'one_time') === 'one_time' ? 'selected' : '' }}>
                                Sekali Bayar / Per Kelas (One-Time)
                            </option>
                            <option value="annual_school" {{ old('billing_type') === 'annual_school' ? 'selected' : '' }}>
                                Lisensi Tahunan Sekolah (Dana BOS)
                            </option>
                        </select>
                        <div class="form-text" style="font-size: .75rem;">Lisensi tahunan berlaku untuk seluruh guru sekolah selama 1 tahun.</div>
                        @error('billing_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="max_students" class="form-label text-secondary fw-semibold small">Kapasitas Maksimal Siswa</label>
                        <input type="number"
                               min="1"
                               class="form-control rounded-3 @error('max_students') is-invalid @enderror"
                               id="max_students"
                               name="max_students"
                               value="{{ old('max_students') }}"
                               placeholder="Contoh: 40 (Kosongkan jika tanpa batas)">
                        <div class="form-text" style="font-size: .75rem;">Batas siswa per sesi. Kosongkan jika tanpa batas siswa (unlimited).</div>
                        @error('max_students')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="duration_hours" class="form-label text-secondary fw-semibold small">Durasi Aktif (Jam)</label>
                        <input type="number"
                               min="1"
                               class="form-control rounded-3 @error('duration_hours') is-invalid @enderror"
                               id="duration_hours"
                               name="duration_hours"
                               value="{{ old('duration_hours', 24) }}"
                               placeholder="Contoh: 24"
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
                               value="{{ old('price', 15000) }}"
                               placeholder="Contoh: 15000"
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
                              rows="3"
                              placeholder="Keterangan singkat mengenai paket ini...">{{ old('description') }}</textarea>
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
                               {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                        <label class="form-check-label text-dark fw-semibold small" for="is_active">
                            Paket Langsung Aktif (Tampil di menu Beli Token guru)
                        </label>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold">
                        Simpan Paket
                    </button>
                    <a href="{{ route('admin.plans.index') }}" class="btn btn-light rounded-3 px-4 py-2">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
