@extends('layouts.app')

@section('title', 'Buat Kampanye Promosi')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.campaigns.index') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kampanye
        </a>
        <h1 class="fw-bold text-midnight fs-3 mt-2 mb-1">Buat Kampanye Promosi Baru</h1>
        <p class="text-secondary mb-0">Rancang program promo token gratis untuk menarik pendaftaran guru baru.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white" style="max-width: 800px;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="{{ route('admin.campaigns.store') }}" novalidate>
                @csrf
                <input type="hidden" name="type" value="registration_trial">

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-8">
                        <label for="name" class="form-label text-secondary fw-semibold small">Nama Kampanye <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control rounded-3 @error('name') is-invalid @enderror"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Promo Peluncuran CBT 2026"
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="code" class="form-label text-secondary fw-semibold small">Kode Unik Promo <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control rounded-3 font-monospace @error('code') is-invalid @enderror"
                               id="code"
                               name="code"
                               value="{{ old('code') }}"
                               placeholder="Contoh: LAUNCH-2026"
                               style="text-transform: uppercase;"
                               required>
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="banner_message" class="form-label text-secondary fw-semibold small">Pesan Banner di Halaman Registrasi</label>
                    <input type="text"
                           class="form-control rounded-3 @error('banner_message') is-invalid @enderror"
                           id="banner_message"
                           name="banner_message"
                           value="{{ old('banner_message') }}"
                           placeholder="Contoh: Daftar sekarang dan dapatkan 1 Token Ujian Gratis (2 Jam, Maks. 40 Siswa)!">
                    <div class="form-text" style="font-size: .75rem;">Pesan ini akan tampil di banner halaman registrasi guru saat kampanye sedang berjalan.</div>
                    @error('banner_message')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="p-3 rounded-3 bg-light border mb-4">
                    <div class="fw-bold text-dark small mb-2"><i class="bi bi-gift text-primary me-1"></i>Konfigurasi Token Hadiah</div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label for="duration_hours" class="form-label text-secondary fw-semibold small">Durasi Token (Jam) <span class="text-danger">*</span></label>
                            <input type="number"
                                   min="1"
                                   class="form-control rounded-3 bg-white @error('duration_hours') is-invalid @enderror"
                                   id="duration_hours"
                                   name="duration_hours"
                                   value="{{ old('duration_hours', 2) }}"
                                   required>
                            @error('duration_hours')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6">
                            <label for="max_students" class="form-label text-secondary fw-semibold small">Kuota Siswa per Token <span class="text-danger">*</span></label>
                            <input type="number"
                                   min="1"
                                   class="form-control rounded-3 bg-white @error('max_students') is-invalid @enderror"
                                   id="max_students"
                                   name="max_students"
                                   value="{{ old('max_students', 40) }}"
                                   required>
                            @error('max_students')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-light border mb-4">
                    <div class="fw-bold text-dark small mb-2"><i class="bi bi-calendar-range text-primary me-1"></i>Periode & Batasan Kampanye</div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="starts_at" class="form-label text-secondary fw-semibold small">Tanggal Mulai Promo (Opsional)</label>
                            <input type="datetime-local"
                                   class="form-control rounded-3 bg-white @error('starts_at') is-invalid @enderror"
                                   id="starts_at"
                                   name="starts_at"
                                   value="{{ old('starts_at') }}">
                            <div class="form-text" style="font-size: .75rem;">Kosongkan jika promo langsung aktif sekarang.</div>
                            @error('starts_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-sm-6">
                            <label for="ends_at" class="form-label text-secondary fw-semibold small">Tanggal Berakhir Promo (Opsional)</label>
                            <input type="datetime-local"
                                   class="form-control rounded-3 bg-white @error('ends_at') is-invalid @enderror"
                                   id="ends_at"
                                   name="ends_at"
                                   value="{{ old('ends_at') }}">
                            <div class="form-text" style="font-size: .75rem;">Promo otomatis berakhir setelah waktu ini. Kosongkan jika tanpa batas akhir.</div>
                            @error('ends_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label for="max_claims" class="form-label text-secondary fw-semibold small">Batas Kuota Guru (Opsional)</label>
                            <input type="number"
                                   min="1"
                                   class="form-control rounded-3 bg-white @error('max_claims') is-invalid @enderror"
                                   id="max_claims"
                                   name="max_claims"
                                   value="{{ old('max_claims') }}"
                                   placeholder="Contoh: 100">
                            <div class="form-text" style="font-size: .75rem;">Maksimal guru yang berhak mengklaim. Kosongkan jika tanpa batas kuota.</div>
                            @error('max_claims')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label text-secondary fw-semibold small">Catatan Internal (Opsional)</label>
                    <textarea class="form-control rounded-3 @error('description') is-invalid @enderror"
                              id="description"
                              name="description"
                              rows="2"
                              placeholder="Catatan strategi atau evaluasi promosi ini...">{{ old('description') }}</textarea>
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
                            Kampanye Aktif
                        </label>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold">
                        Simpan Kampanye
                    </button>
                    <a href="{{ route('admin.campaigns.index') }}" class="btn btn-light rounded-3 px-4 py-2">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
