@extends('layouts.app')

@section('title', 'Token Guru - ' . ($school->name ?? 'Sekolah'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2.5 py-1.5 rounded-pill small">
                    <i class="bi bi-building me-1"></i> {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Token Guru</h1>
            <p class="text-secondary mb-0">Kelola token yang Anda beli dan assign ke guru-guru di sekolah Anda.</p>
        </div>

        <a href="{{ route('school.subscriptions.plans') }}" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold d-flex align-items-center">
            <i class="bi bi-plus-circle fs-5 me-2"></i> Beli Token Baru
        </a>
    </div>

    <div class="alert alert-info border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0"></i>
        <div class="small">
            <strong>Cara kerja token sekolah:</strong>
            Sekolah membeli token menggunakan sistem yang sama dengan guru, lalu mengassign token ke guru yang diinginkan.
            Guru penerima tidak perlu membeli token sendiri &mdash; siswa cukup memasukkan token yang telah diassign ke guru tersebut.
        </div>
    </div>

    {{-- Daftar Token --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-0">
            @if ($subscriptions->isEmpty())
                <div class="text-center py-5">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3 text-muted">
                        <i class="bi bi-key fs-1"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Belum ada token</h5>
                    <p class="text-secondary small mb-4">Beli token untuk kemudian diassign ke guru-guru di sekolah Anda.</p>
                    <a href="{{ route('school.subscriptions.plans') }}" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="bi bi-plus-circle me-2"></i> Beli Token Sekarang
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width: 920px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="min-width: 140px;">Token</th>
                                <th style="min-width: 150px;">Paket</th>
                                <th style="min-width: 90px;">Status</th>
                                <th style="min-width: 160px;">Assigned ke Guru</th>
                                <th style="min-width: 160px;">Tertaut ke Ujian</th>
                                <th style="min-width: 90px;">Sesi Siswa</th>
                                <th style="min-width: 130px;">Berlaku Hingga</th>
                                <th class="pe-4 text-end" style="min-width: 110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($subscriptions as $sub)
                                <tr>
                                    <td class="ps-4">
                                        @if ($sub->token)
                                            <code class="bg-light rounded px-2 py-1 small user-select-all">
                                                {{ $sub->token }}
                                            </code>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="small fw-medium">{{ $sub->planOption?->name ?? '—' }}</span>
                                    </td>
                                    <td>
                                        @if ($sub->status === 'paid' && $sub->isTokenUsable())
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                        @elseif ($sub->status === 'paid')
                                            <span class="badge bg-warning-subtle text-warning">Kedaluwarsa</span>
                                        @elseif ($sub->status === 'pending')
                                            <span class="badge bg-secondary-subtle text-secondary">Menunggu Bayar</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">{{ ucfirst($sub->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($sub->assignedTo)
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex justify-content-center align-items-center" style="width:28px;height:28px;font-size:.75rem;font-weight:700;">
                                                    {{ strtoupper(substr($sub->assignedTo->full_name, 0, 1)) }}
                                                </div>
                                                <span class="small fw-medium">{{ $sub->assignedTo->full_name }}</span>
                                            </div>
                                        @else
                                            <span class="text-muted small">Belum diassign</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($sub->examUrl)
                                            <span class="badge bg-primary-subtle text-primary text-truncate d-inline-block" style="max-width: 180px;" title="{{ $sub->examUrl->exam_name }}">
                                                <i class="bi bi-link-45deg me-1"></i>{{ $sub->examUrl->exam_name }}
                                            </span>
                                        @else
                                            <span class="text-muted small" title="Siswa mengikuti URL ujian aktif yang diset oleh guru">
                                                <i class="bi bi-arrow-repeat me-1"></i>Ujian Aktif Guru
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="small text-secondary">{{ $sub->activation_sessions_count }} sesi</span>
                                    </td>
                                    <td>
                                        <span class="small {{ $sub->token_expired_at?->isPast() ? 'text-danger' : 'text-secondary' }}">
                                            {{ $sub->token_expired_at ? $sub->token_expired_at->translatedFormat('d M Y, H:i') : '—' }}
                                        </span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        @if ($sub->status === 'pending')
                                            <a href="{{ route('school.subscriptions.show', $sub->order_id) }}" class="btn btn-sm btn-outline-primary rounded-3">
                                                <i class="bi bi-credit-card me-1"></i> Bayar
                                            </a>
                                        @elseif ($sub->isPaid())
                                            <div class="d-inline-flex gap-1">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary rounded-3"
                                                    onclick="openSchoolOverrideModal(@js($sub->id), @js($sub->order_id), @js($sub->token), @js($sub->max_students), @js($sub->token_expired_at?->format('Y-m-d\TH:i')))"
                                                    title="Ubah Kuota & Perpanjang Waktu">
                                                    <i class="bi bi-clock-history"></i> Kuota & Waktu
                                                </button>
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-secondary rounded-3"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#assignModal{{ $sub->id }}">
                                                    <i class="bi bi-sliders me-1"></i> Penugasan
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>

                                {{-- Modal Assign Guru & Ujian --}}
                                @if ($sub->isPaid())
                                    <div class="modal fade" id="assignModal{{ $sub->id }}" tabindex="-1" aria-labelledby="assignModalLabel{{ $sub->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 rounded-4 shadow">
                                                <div class="modal-header border-0 pb-0">
                                                    <h5 class="modal-title fw-bold" id="assignModalLabel{{ $sub->id }}">
                                                        Atur Penugasan Token
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                </div>
                                                <form method="POST" action="{{ route('school.subscriptions.assign', $sub) }}">
                                                    @csrf
                                                    @method('POST')
                                                    <div class="modal-body">
                                                        <div class="p-3 bg-light rounded-3 mb-3">
                                                            <div class="text-secondary small">Kode Token</div>
                                                            <code class="fw-bold fs-6">{{ $sub->token ?? '—' }}</code>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">1. Guru Pengawas / Penerima</label>
                                                            <select name="assigned_to_user_id" class="form-select rounded-3">
                                                                <option value="">— Belum ditugaskan ke guru —</option>
                                                                @foreach ($teachers as $teacher)
                                                                    <option value="{{ $teacher->id }}"
                                                                        {{ $sub->assigned_to_user_id === $teacher->id ? 'selected' : '' }}>
                                                                        {{ $teacher->full_name }}
                                                                        @if ($teacher->email)
                                                                            ({{ $teacher->email }})
                                                                        @endif
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <div class="form-text mt-1">
                                                                Pilih guru yang bertanggung jawab atas kelas/token ini.
                                                            </div>
                                                        </div>

                                                        <div class="mb-2">
                                                            <label class="form-label fw-semibold">2. Soal Ujian (Opsional)</label>
                                                            <select name="exam_url_id" class="form-select rounded-3">
                                                                <option value="">— Ikuti Ujian Aktif Milik Guru —</option>
                                                                @foreach ($examUrls as $exam)
                                                                    <option value="{{ $exam->id }}"
                                                                        {{ $sub->exam_url_id === $exam->id ? 'selected' : '' }}>
                                                                        {{ $exam->exam_name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <div class="form-text mt-1">
                                                                Jika Anda memilih soal dari Bank Soal Sekolah, siswa yang memasukkan token ini akan langsung diarahkan ke soal tersebut.
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 pt-0">
                                                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary rounded-3 fw-semibold">
                                                            <i class="bi bi-check-circle me-1"></i> Simpan Pengaturan
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Override Kuota & Durasi Token (School Admin) --}}
    <div class="modal fade" id="schoolOverrideModal" tabindex="-1" aria-labelledby="schoolOverrideModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="schoolOverrideForm" method="POST" action="">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold text-dark" id="schoolOverrideModalLabel">Ubah Kuota & Waktu Token</h5>
                            <p class="text-secondary small mb-0" id="schoolOverrideOrderDisplay">-</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">KODE TOKEN</label>
                            <input type="text" id="schoolOverrideTokenDisplay" class="form-control rounded-3 font-monospace bg-light fw-bold" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="school_override_max_students" class="form-label small fw-semibold text-dark">Kapasitas Maksimal Siswa</label>
                            <div class="input-group">
                                <input type="number" name="max_students" id="school_override_max_students" class="form-control rounded-start-3" min="1" placeholder="Kosongkan jika Unlimited">
                                <span class="input-group-text bg-light">Siswa</span>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="is_unlimited" value="1" id="school_override_is_unlimited" onchange="toggleSchoolUnlimited(this.checked)">
                                <label class="form-check-label small text-secondary" for="school_override_is_unlimited">
                                    Setel Siswa Tanpa Batas (Unlimited)
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Perpanjang Waktu Instan</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setSchoolAddMinutes(5)">+5 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setSchoolAddMinutes(15)">+15 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setSchoolAddMinutes(30)">+30 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setSchoolAddMinutes(60)">+1 Jam</button>
                            </div>
                            <input type="hidden" name="add_minutes" id="school_override_add_minutes">
                            <div id="schoolAddMinutesNotice" class="small text-success fw-semibold mt-1" style="display: none;"></div>
                        </div>

                        <div class="mb-3">
                            <label for="school_override_token_expired_at" class="form-label small fw-semibold text-dark">Atau Tentukan Tanggal & Jam Kedaluwarsa</label>
                            <input type="datetime-local" name="token_expired_at" id="school_override_token_expired_at" class="form-control rounded-3">
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openSchoolOverrideModal(subscriptionId, orderId, tokenStr, maxStudents, expiredAt) {
        const form = document.getElementById('schoolOverrideForm');
        form.action = `/school/token/${subscriptionId}/override`;
        document.getElementById('schoolOverrideOrderDisplay').innerText = `Order ID: #${orderId}`;
        document.getElementById('schoolOverrideTokenDisplay').value = tokenStr || '-';

        const maxStudentsInput = document.getElementById('school_override_max_students');
        const unlimitedCheck = document.getElementById('school_override_is_unlimited');

        if (maxStudents === null || maxStudents === undefined || maxStudents === '') {
            unlimitedCheck.checked = true;
            maxStudentsInput.value = '';
            maxStudentsInput.disabled = true;
        } else {
            unlimitedCheck.checked = false;
            maxStudentsInput.value = maxStudents;
            maxStudentsInput.disabled = false;
        }

        document.getElementById('school_override_token_expired_at').value = expiredAt || '';
        document.getElementById('school_override_add_minutes').value = '';
        document.getElementById('schoolAddMinutesNotice').style.display = 'none';

        new bootstrap.Modal(document.getElementById('schoolOverrideModal')).show();
    }

    function toggleSchoolUnlimited(isUnlimited) {
        const input = document.getElementById('school_override_max_students');
        if (isUnlimited) {
            input.value = '';
            input.disabled = true;
        } else {
            input.disabled = false;
        }
    }

    function setSchoolAddMinutes(minutes) {
        document.getElementById('school_override_add_minutes').value = minutes;
        const notice = document.getElementById('schoolAddMinutesNotice');
        notice.innerText = `Akan menambah +${minutes} menit dari waktu selesai atau sekarang.`;
        notice.style.display = 'block';
    }
</script>
@endpush

