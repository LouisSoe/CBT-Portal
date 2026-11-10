@extends('layouts.app')

@section('title', 'Tambah URL Ujian - ' . ($school->name ?? 'Sekolah'))

@section('content')
    <div class="mb-4">
        <a href="{{ route('school.exam-urls.index') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Bank URL
        </a>
        <h1 class="fw-bold text-midnight fs-3 mt-2 mb-1">Tambah URL Ujian Sekolah</h1>
        <p class="text-secondary mb-0">Tautan ini dapat dihubungkan ke jadwal ujian bersama untuk seluruh kelas atau pengawas.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white" style="max-width: 800px;">
        <div class="card-body p-4 p-md-5">
            <form method="POST" action="{{ route('school.exam-urls.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="exam_name" class="form-label text-secondary fw-semibold small">Nama Ujian / Mata Pelajaran</label>
                    <input type="text"
                           class="form-control rounded-3 @error('exam_name') is-invalid @enderror"
                           id="exam_name"
                           name="exam_name"
                           value="{{ old('exam_name') }}"
                           placeholder="Contoh: Penilaian Akhir Semester - Matematika"
                           required>
                    @error('exam_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="url" class="form-label text-secondary fw-semibold small">URL Ujian (Tautan Soal)</label>
                    <input type="url"
                           class="form-control rounded-3 @error('url') is-invalid @enderror"
                           id="url"
                           name="url"
                           value="{{ old('url') }}"
                           placeholder="https://forms.google.com/... atau https://quizizz.com/..."
                           required>
                    @error('url')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4 p-3 bg-light rounded-3 border">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="has_violation_limit" name="has_violation_limit" value="1"
                               {{ old('has_violation_limit') ? 'checked' : '' }}
                               onchange="document.getElementById('max_violations_container').style.display = this.checked ? 'block' : 'none'">
                        <label class="form-check-label fw-semibold text-dark small" for="has_violation_limit">
                            Aktifkan Batas Pelanggaran Siswa
                        </label>
                    </div>
                    <div class="text-muted small mb-2">
                        Bila diaktifkan, setiap kali siswa melanggar, layar langsung terkunci dan wajib memasukkan token pelanggaran. Jika siswa melanggar melebihi batas toleransi, ujian langsung diblokir permanen.
                    </div>
                    <div id="max_violations_container" style="display: {{ old('has_violation_limit') ? 'block' : 'none' }};">
                        <label for="max_violations" class="form-label text-secondary fw-semibold small">Maksimal Toleransi Pelanggaran</label>
                        <select class="form-select rounded-3" id="max_violations" name="max_violations" style="max-width: 320px;">
                            <option value="1" {{ old('max_violations', '2') == '1' ? 'selected' : '' }}>1x Toleransi (Pelanggaran ke-2 Diblokir)</option>
                            <option value="2" {{ old('max_violations', '2') == '2' ? 'selected' : '' }}>2x Toleransi (Pelanggaran ke-3 Diblokir - Standar)</option>
                            <option value="3" {{ old('max_violations', '2') == '3' ? 'selected' : '' }}>3x Toleransi (Pelanggaran ke-4 Diblokir)</option>
                        </select>
                        <div class="form-text small text-muted">
                            Siswa terkunci di setiap pelanggaran. Batas ini menentukan berapa kali siswa diizinkan membuka kunci sebelum diblokir permanen.
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="notes" class="form-label text-secondary fw-semibold small">Catatan Tambahan (Opsional)</label>
                    <textarea class="form-control rounded-3 @error('notes') is-invalid @enderror"
                              id="notes"
                              name="notes"
                              rows="3"
                              placeholder="Keterangan untuk pengawas atau siswa...">{{ old('notes') }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('school.exam-urls.index') }}" class="btn btn-light rounded-3 px-4">Batal</a>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan URL Ujian
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

