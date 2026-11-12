@extends('layouts.app')

@section('title', 'Daftar URL Ujian')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Daftar URL Ujian</h1>
            <p class="text-secondary mb-0">
                Simpan URL ujian Anda (Google Form, Kahoot, Quizizz, dsb) dan hubungkan ke token kelas yang aktif.
            </p>
        </div>

        <button type="button" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center flex-shrink-0"
                data-bs-toggle="modal" data-bs-target="#examUrlModal"
                onclick="resetExamUrlForm()">
            <i class="bi bi-plus fs-5 me-2"></i> Tambah URL
        </button>
    </div>

    {{-- Tabel URL ujian --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($examUrls->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-link-45deg text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada URL ujian</h6>
                    <p class="text-secondary small mb-3">
                        Tambahkan URL ujian pertama Anda untuk mulai mengarahkan siswa.
                    </p>
                    <button type="button" class="btn btn-primary rounded-3 px-4"
                            data-bs-toggle="modal" data-bs-target="#examUrlModal"
                            onclick="resetExamUrlForm()">
                        <i class="bi bi-plus me-1"></i> Tambah URL
                    </button>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 860px;">
                        <thead>
                            <tr class="text-secondary small">
                                <th class="fw-semibold border-0" style="min-width: 180px;">NAMA UJIAN</th>
                                <th class="fw-semibold border-0" style="min-width: 200px;">LINK SOAL</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 160px;">TOLERANSI PELANGGARAN</th>
                                <th class="fw-semibold border-0" style="min-width: 130px;">TOKEN TERIKAT</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 100px;">SESI SISWA</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 120px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($examUrls as $examUrl)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">
                                            {{ $examUrl->exam_name }}
                                        </div>
                                        @if ($examUrl->notes)
                                            <div class="text-muted" style="font-size: .75rem;">{{ $examUrl->notes }}</div>
                                        @endif
                                    </td>

                                    <td style="max-width: 18rem;">
                                        <a href="{{ $examUrl->url }}" target="_blank" rel="noopener noreferrer"
                                           class="text-secondary small text-break">
                                            {{ \Illuminate\Support\Str::limit($examUrl->url, 50) }}
                                        </a>
                                    </td>

                                    <td class="text-center">
                                        @if ($examUrl->hasViolationLimit())
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 fw-semibold" title="Toleransi {{ $examUrl->max_violations }}x token pelanggaran (pelanggaran ke-{{ $examUrl->max_violations + 1 }} langsung diblokir)">
                                                <i class="bi bi-shield-lock me-1"></i> Toleransi {{ $examUrl->max_violations }}x (ke-{{ $examUrl->max_violations + 1 }} Blokir)
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted rounded-pill px-3 py-1">
                                                <i class="bi bi-shield-slash me-1"></i> Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @php
                                            $activeTokens = $examUrl->subscriptions ? $examUrl->subscriptions->filter(fn ($s) => $s->isTokenUsable()) : collect();
                                        @endphp
                                        @if ($activeTokens->isNotEmpty())
                                            @foreach ($activeTokens as $t)
                                                <div class="d-flex align-items-center gap-1">
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: .75rem;">
                                                        {{ \Illuminate\Support\Str::limit($t->token, 16) }}
                                                    </span>
                                                    <button type="button" class="btn btn-sm btn-link text-secondary p-0" title="Salin Token" onclick="copyText(@js($t->token), this)">
                                                        <i class="bi bi-clipboard" style="font-size: .75rem;"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark fw-semibold">
                                            {{ $examUrl->activation_sessions_count }}
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        @if (! $examUrl->is_active)
                                            <span class="badge rounded-pill bg-light text-muted">Nonaktif</span>
                                        @elseif ($activeTokens->isNotEmpty())
                                            <span class="badge rounded-pill bg-success-subtle text-success fw-semibold">
                                                <i class="bi bi-broadcast me-1"></i>Berjalan
                                            </span>
                                        @else
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">Siap</span>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary rounded-3 px-3"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#examUrlModal"
                                                    onclick="fillExamUrlForm(@js([
                                                        'id' => $examUrl->id,
                                                        'exam_name' => $examUrl->exam_name,
                                                        'url' => $examUrl->url,
                                                        'notes' => $examUrl->notes,
                                                        'is_active' => $examUrl->is_active,
                                                        'max_violations' => $examUrl->max_violations,
                                                        'action' => route('exam-urls.update', $examUrl),
                                                    ]))">
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('exam-urls.destroy', $examUrl) }}"
                                                  onsubmit="return confirm('Hapus URL ujian &quot;{{ $examUrl->exam_name }}&quot;? Sesi siswa yang sudah tercatat tetap tersimpan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                                                    Hapus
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

    {{-- Modal tambah/edit --}}
    <div class="modal fade" id="examUrlModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" id="examUrlForm" action="{{ route('exam-urls.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="examUrlMethod" value="POST">

                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark" id="examUrlModalTitle">Tambah URL Ujian</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-3">
                        <div class="alert alert-warning border-0 rounded-3 small d-none" id="examUrlFormError"></div>

                        <div class="mb-3">
                            <label for="exam_name" class="form-label text-secondary fw-semibold small">NAMA UJIAN</label>
                            <input type="text" class="form-control rounded-3 py-2" id="exam_name" name="exam_name"
                                   placeholder="Contoh: UTS Matematika Kelas XI" maxlength="255" required>
                            <div class="form-text small">Nama ini hanya untuk Anda, agar mudah dibedakan.</div>
                        </div>

                        <div class="mb-3">
                            <label for="url" class="form-label text-secondary fw-semibold small">URL UJIAN</label>
                            <input type="url" class="form-control rounded-3 py-2" id="url" name="url"
                                   placeholder="https://forms.gle/xxxxx" maxlength="2048" required>
                            <div class="form-text small">
                                Boleh Google Form, Kahoot, Quizizz, atau aplikasi lain. Wajib diawali http:// atau https://
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label text-secondary fw-semibold small">CATATAN (OPSIONAL)</label>
                            <input type="text" class="form-control rounded-3 py-2" id="notes" name="notes"
                                   placeholder="Contoh: kode akses 12345" maxlength="255">
                        </div>

                        {{-- Batas Pelanggaran Siswa --}}
                        <div class="mb-3 p-3 rounded-3 bg-light border border-light-subtle">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="has_violation_limit" name="has_violation_limit" value="1" onchange="toggleViolationLimit(this.checked)">
                                <label class="form-check-label fw-semibold text-dark small" for="has_violation_limit">
                                    Batasi Pelanggaran Siswa
                                </label>
                            </div>
                            <div class="text-secondary small mb-2" style="font-size: .78rem;">
                                Jika aktif, setiap kali siswa melanggar (keluar aplikasi), layar langsung terkunci dan wajib memasukkan Token Pelanggaran. Jika pelanggaran melebihi batas toleransi ini, ujian akan langsung diblokir permanen.
                            </div>
                            <div id="violationLimitInputContainer" class="d-none pt-2 border-top">
                                <label for="max_violations" class="form-label text-secondary fw-semibold small mb-1">JUMLAH TOLERANSI PELANGGARAN</label>
                                <select class="form-select rounded-3 py-2" id="max_violations" name="max_violations">
                                    <option value="1">1x Toleransi (Pelanggaran ke-2 langsung Diblokir)</option>
                                    <option value="2" selected>2x Toleransi (Pelanggaran ke-3 langsung Diblokir - Standar)</option>
                                    <option value="3">3x Toleransi (Pelanggaran ke-4 langsung Diblokir)</option>
                                </select>
                                <div class="form-text small text-muted">
                                    Siswa terkunci di setiap pelanggaran. Batas ini menentukan berapa kali siswa diizinkan membuka kunci sebelum diblokir permanen.
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" checked>
                            <label class="form-check-label small text-dark" for="is_active">
                                URL dapat dipakai (bila dinonaktifkan, siswa tidak dapat membuka ujian ini)
                            </label>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function toggleViolationLimit(checked) {
        const container = document.getElementById('violationLimitInputContainer');
        if (checked) {
            container.classList.remove('d-none');
        } else {
            container.classList.add('d-none');
        }
    }

    function resetExamUrlForm() {
        document.getElementById('examUrlModalTitle').textContent = 'Tambah URL Ujian';
        document.getElementById('examUrlForm').action = @js(route('exam-urls.store'));
        document.getElementById('examUrlMethod').value = 'POST';
        document.getElementById('exam_name').value = '';
        document.getElementById('url').value = '';
        document.getElementById('notes').value = '';
        document.getElementById('is_active').checked = true;
        document.getElementById('has_violation_limit').checked = false;
        document.getElementById('max_violations').value = '2';
        toggleViolationLimit(false);
        document.getElementById('examUrlFormError').classList.add('d-none');
    }

    function fillExamUrlForm(data) {
        document.getElementById('examUrlModalTitle').textContent = 'Edit URL Ujian';
        document.getElementById('examUrlForm').action = data.action;
        document.getElementById('examUrlMethod').value = 'PUT';
        document.getElementById('exam_name').value = data.exam_name ?? '';
        document.getElementById('url').value = data.url ?? '';
        document.getElementById('notes').value = data.notes ?? '';
        document.getElementById('is_active').checked = !!data.is_active;

        const hasLimit = data.max_violations !== null && data.max_violations !== undefined;
        document.getElementById('has_violation_limit').checked = hasLimit;
        document.getElementById('max_violations').value = hasLimit ? String(data.max_violations) : '2';
        toggleViolationLimit(hasLimit);

        document.getElementById('examUrlFormError').classList.add('d-none');
    }

    function copyText(text, btn) {
        const done = () => {
            const asal = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = asal; }, 1800);
        };

        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(done).catch(() => alert('Gagal menyalin URL.'));
        } else {
            alert('Browser tidak mendukung penyalinan otomatis.');
        }
    }

    // Tampilkan kembali modal bila validasi gagal.
    @if ($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            const errorBox = document.getElementById('examUrlFormError');
            errorBox.textContent = @js($errors->first());
            errorBox.classList.remove('d-none');
            new bootstrap.Modal(document.getElementById('examUrlModal')).show();
        });
    @endif
</script>
@endpush
