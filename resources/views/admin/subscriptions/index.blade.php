@extends('layouts.app')

@section('title', 'Semua Token & Transaksi')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Semua Token & Transaksi</h1>
            <p class="text-secondary mb-0">Monitor seluruh riwayat pembelian token kelas dan aktivasi siswa lintas guru.</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text"
                               class="form-control bg-light border-0"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari Order ID, token, atau nama/username guru...">
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="status" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="paid" {{ ($filters['status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                        <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="expired" {{ ($filters['status'] ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <select name="plan_option_id" class="form-select bg-light border-0" onchange="this.form.submit()">
                        <option value="">Semua Paket</option>
                        @foreach ($plans as $p)
                            <option value="{{ $p->id }}" {{ ($filters['plan_option_id'] ?? '') == $p->id ? 'selected' : '' }}>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Filter</button>
                    @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['plan_option_id']))
                        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-light rounded-3" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Subscriptions --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($subscriptions->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-receipt text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Tidak ada data transaksi</h6>
                    <p class="text-secondary small mb-3">Tidak ada transaksi yang cocok dengan kriteria filter Anda.</p>
                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-light rounded-3 px-4">
                        Reset Filter
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 820px;">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0" style="min-width: 140px;">ORDER ID</th>
                                <th class="fw-semibold border-0" style="min-width: 140px;">GURU</th>
                                <th class="fw-semibold border-0" style="min-width: 140px;">PAKET</th>
                                <th class="fw-semibold border-0" style="min-width: 140px;">TOKEN KELAS</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">SESI</th>
                                <th class="fw-semibold border-0 text-center" style="min-width: 90px;">STATUS</th>
                                <th class="fw-semibold border-0 text-end" style="min-width: 80px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($subscriptions as $sub)
                                @php
                                    $badge = match ($sub->status) {
                                        'paid' => 'bg-success-subtle text-success',
                                        'pending' => 'bg-warning-subtle text-warning-emphasis',
                                        'cancelled' => 'bg-secondary-subtle text-secondary',
                                        default => 'bg-danger-subtle text-danger',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark small">{{ $sub->order_id }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            {{ $sub->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                        </div>
                                    </td>

                                    <td>
                                        <div class="fw-semibold text-dark small">{{ $sub->user?->full_name ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">{{ '@' . ($sub->user?->username ?? '-') }}</div>
                                    </td>

                                    <td>
                                        <div class="text-dark small fw-semibold">{{ $sub->planOption?->name ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: .7rem;">
                                            Rp {{ number_format((float) $sub->amount, 0, ',', '.') }}
                                        </div>
                                    </td>

                                    <td>
                                        @if ($sub->isTokenUsable())
                                            <span class="badge bg-light text-dark fw-bold" style="font-family: 'Courier New', monospace; font-size: .8rem;">
                                                {{ $sub->token }}
                                            </span>
                                            <div class="text-muted" style="font-size: .7rem;">
                                                s/d {{ $sub->token_expired_at?->translatedFormat('d M Y, H:i') }}
                                            </div>
                                        @elseif ($sub->token)
                                            <span class="text-muted small text-decoration-line-through">{{ $sub->token }}</span>
                                            <span class="badge bg-danger-subtle text-danger ms-1" style="font-size: .65rem;">Expired</span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark fw-semibold" title="Total siswa masuk">
                                            {{ $sub->activation_sessions_count }} siswa
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $badge }} fw-semibold text-uppercase" style="font-size: .68rem;">
                                            {{ $sub->status }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-2"
                                                    title="Ubah Kuota & Masa Berlaku"
                                                    onclick="openOverrideModal(@js($sub->id), @js($sub->order_id), @js($sub->token), @js($sub->max_students), @js($sub->token_expired_at?->format('Y-m-d\TH:i')))">
                                                <i class="bi bi-pencil-square"></i> Ubah
                                            </button>
                                            @if ($sub->status !== 'cancelled')
                                                <form method="POST" action="{{ route('admin.subscriptions.cancel', $sub) }}" class="d-inline"
                                                      onsubmit="return confirm('Batalkan pesanan token #{{ $sub->order_id }}?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-light rounded-3 text-danger" title="Batalkan token/pesanan">
                                                        <i class="bi bi-x-circle me-1"></i> Batalkan
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small align-self-center">Dibatalkan</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $subscriptions->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Override Kuota & Durasi Token (Super Admin) --}}
    <div class="modal fade" id="overrideModal" tabindex="-1" aria-labelledby="overrideModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="overrideForm" method="POST" action="">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold text-dark" id="overrideModalLabel">Ubah Kuota & Waktu Token</h5>
                            <p class="text-secondary small mb-0" id="overrideOrderDisplay">-</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">KODE TOKEN</label>
                            <input type="text" id="overrideTokenDisplay" class="form-control rounded-3 font-monospace bg-light fw-bold" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="override_max_students" class="form-label small fw-semibold text-dark">Kapasitas Maksimal Siswa</label>
                            <div class="input-group">
                                <input type="number" name="max_students" id="override_max_students" class="form-control rounded-start-3" min="1" placeholder="Kosongkan jika Unlimited">
                                <span class="input-group-text bg-light">Siswa</span>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="is_unlimited" value="1" id="override_is_unlimited" onchange="toggleUnlimited(this.checked)">
                                <label class="form-check-label small text-secondary" for="override_is_unlimited">
                                    Setel Siswa Tanpa Batas (Unlimited)
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Perpanjang Waktu Instan</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setAddMinutes(5)">+5 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setAddMinutes(15)">+15 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setAddMinutes(30)">+30 Menit</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" onclick="setAddMinutes(60)">+1 Jam</button>
                            </div>
                            <input type="hidden" name="add_minutes" id="override_add_minutes">
                            <div id="addMinutesNotice" class="small text-success fw-semibold mt-1" style="display: none;"></div>
                        </div>

                        <div class="mb-3">
                            <label for="override_token_expired_at" class="form-label small fw-semibold text-dark">Atau Tentukan Tanggal & Jam Kedaluwarsa</label>
                            <input type="datetime-local" name="token_expired_at" id="override_token_expired_at" class="form-control rounded-3">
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
    function openOverrideModal(subscriptionId, orderId, tokenStr, maxStudents, expiredAt) {
        const form = document.getElementById('overrideForm');
        form.action = `/admin/token/${subscriptionId}/override`;
        document.getElementById('overrideOrderDisplay').innerText = `Order ID: #${orderId}`;
        document.getElementById('overrideTokenDisplay').value = tokenStr || '-';

        const maxStudentsInput = document.getElementById('override_max_students');
        const unlimitedCheck = document.getElementById('override_is_unlimited');

        if (maxStudents === null || maxStudents === undefined || maxStudents === '') {
            unlimitedCheck.checked = true;
            maxStudentsInput.value = '';
            maxStudentsInput.disabled = true;
        } else {
            unlimitedCheck.checked = false;
            maxStudentsInput.value = maxStudents;
            maxStudentsInput.disabled = false;
        }

        document.getElementById('override_token_expired_at').value = expiredAt || '';
        document.getElementById('override_add_minutes').value = '';
        document.getElementById('addMinutesNotice').style.display = 'none';

        new bootstrap.Modal(document.getElementById('overrideModal')).show();
    }

    function toggleUnlimited(isUnlimited) {
        const input = document.getElementById('override_max_students');
        if (isUnlimited) {
            input.value = '';
            input.disabled = true;
        } else {
            input.disabled = false;
        }
    }

    function setAddMinutes(minutes) {
        document.getElementById('override_add_minutes').value = minutes;
        const notice = document.getElementById('addMinutesNotice');
        notice.innerText = `Akan menambah +${minutes} menit dari waktu selesai atau sekarang.`;
        notice.style.display = 'block';
    }
</script>
@endpush
