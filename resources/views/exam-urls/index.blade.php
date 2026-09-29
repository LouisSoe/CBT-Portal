@extends('layouts.app')

@section('title', 'Daftar URL Ujian')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Daftar URL Ujian</h1>
            <p class="text-secondary mb-0">
                Simpan URL ujian Anda (Google Form, Kahoot, Quizizz, dsb) dan pilih satu sebagai tujuan aktif.
            </p>
        </div>

        <button type="button" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center flex-shrink-0"
                data-bs-toggle="modal" data-bs-target="#examUrlModal"
                onclick="resetExamUrlForm()">
            <i class="bi bi-plus fs-5 me-2"></i> Tambah URL
        </button>
    </div>

    {{-- Peringatan perilaku ganti URL di tengah ujian --}}
    <div class="alert alert-warning border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0"></i>
        <div class="small">
            <strong>Mengganti URL tidak memindahkan siswa yang sedang ujian.</strong>
            Siswa yang sudah masuk tetap berada di URL lamanya. Agar pindah ke URL baru, mereka harus
            <strong>memasukkan token ulang</strong>. Siswa yang belum masuk akan langsung diarahkan ke URL baru.
        </div>
    </div>

    {{-- URL aktif saat ini --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-4">
            <div class="text-uppercase text-secondary fw-semibold mb-2" style="font-size: .7rem; letter-spacing: .5px;">
                URL UJIAN AKTIF SAAT INI
            </div>

            @if ($activeExamUrl)
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="overflow-hidden">
                        <div class="fw-bold text-dark mb-1">
                            <i class="bi bi-broadcast text-success me-1"></i>{{ $activeExamUrl->exam_name }}
                        </div>
                        <a href="{{ $activeExamUrl->url }}" target="_blank" rel="noopener noreferrer"
                           class="text-secondary small text-break d-inline-flex align-items-center gap-1">
                            {{ $activeExamUrl->url }}
                            <i class="bi bi-box-arrow-up-right" style="font-size: .75rem;"></i>
                        </a>
                    </div>

                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3"
                                onclick="copyText(@js($activeExamUrl->url), this)">
                            <i class="bi bi-clipboard me-1"></i> Salin
                        </button>
                        <form method="POST" action="{{ route('exam-urls.deactivate') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-3 px-3">
                                <i class="bi bi-x-circle me-1"></i> Lepas
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="alert alert-secondary border-0 rounded-3 mb-0 small">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Belum ada URL ujian aktif. Siswa yang memasukkan token <strong>belum bisa diarahkan</strong>
                    ke ujian sampai Anda mengaktifkan salah satu URL di bawah.
                </div>
            @endif
        </div>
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
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0">NAMA UJIAN</th>
                                <th class="fw-semibold border-0">URL</th>
                                <th class="fw-semibold border-0 text-center">SESI SISWA</th>
                                <th class="fw-semibold border-0 text-center">STATUS</th>
                                <th class="fw-semibold border-0 text-end">AKSI</th>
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

                                    <td style="max-width: 22rem;">
                                        <a href="{{ $examUrl->url }}" target="_blank" rel="noopener noreferrer"
                                           class="text-secondary small text-break">
                                            {{ \Illuminate\Support\Str::limit($examUrl->url, 60) }}
                                        </a>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark fw-semibold">
                                            {{ $examUrl->activation_sessions_count }}
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        @if ($examUrl->is_current)
                                            <span class="badge rounded-pill text-success" style="background-color: #d1eae0;">
                                                <i class="bi bi-broadcast me-1"></i>AKTIF
                                            </span>
                                        @elseif ($examUrl->is_active)
                                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">Siap</span>
                                        @else
                                            <span class="badge rounded-pill bg-light text-muted">Nonaktif</span>
                                        @endif
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @unless ($examUrl->is_current)
                                                @if ($examUrl->is_active)
                                                    <form method="POST" action="{{ route('exam-urls.activate', $examUrl) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3"
                                                                title="Jadikan URL aktif">
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                @endif
                                            @endunless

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

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" checked>
                            <label class="form-check-label small text-dark" for="is_active">
                                URL dapat dipakai (centang untuk mengizinkan dijadikan URL aktif)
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
    function resetExamUrlForm() {
        document.getElementById('examUrlModalTitle').textContent = 'Tambah URL Ujian';
        document.getElementById('examUrlForm').action = @js(route('exam-urls.store'));
        document.getElementById('examUrlMethod').value = 'POST';
        document.getElementById('exam_name').value = '';
        document.getElementById('url').value = '';
        document.getElementById('notes').value = '';
        document.getElementById('is_active').checked = true;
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
