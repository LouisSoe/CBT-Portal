@extends('layouts.app')

@section('title', 'Monitoring Ujian')

@php
    $statusMeta = [
        'masuk' => ['label' => 'Masuk', 'badge' => 'bg-primary-subtle text-primary', 'icon' => 'bi-box-arrow-in-right'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-clock-history'],
    ];
@endphp

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Monitoring Ujian</h1>
            <p class="text-secondary mb-0">Pantau siswa yang masuk ujian melalui token kelas Anda.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <span class="badge rounded-pill bg-light text-secondary fw-medium px-3 py-2" id="refreshInfo">
                <i class="bi bi-arrow-repeat me-1"></i>Terhubung
            </span>

            <form method="POST" action="{{ route('monitoring.end-all') }}"
                  onsubmit="return confirm('Akhiri SEMUA sesi siswa yang masih berjalan?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger rounded-3 px-3 py-2 fw-semibold">
                    <i class="bi bi-stop-circle me-1"></i> Akhiri Semua
                </button>
            </form>
        </div>
    </div>

    {{--
        Kejujuran status: URL ujian bisa berupa Google Form/Kahoot/Quizizz yang
        tidak dapat memanggil API kita, jadi tidak ada data kehadiran real-time.
    --}}
    <div class="alert alert-secondary border-0 rounded-3 shadow-sm-custom d-flex gap-3 mb-4">
        <i class="bi bi-info-circle fs-4 flex-shrink-0"></i>
        <div class="small">
            <strong>Status di sini mencatat aktivitas masuk, bukan kehadiran langsung.</strong>
            Karena URL ujian dapat menunjuk ke layanan pihak ketiga (Google Form, Kahoot, Quizizz),
            sistem tidak menerima sinyal berkala. Status hanya: <em>Masuk</em> (sudah pakai token),
            <em>Selesai</em> (ditandai selesai atau diakhiri), dan <em>Kedaluwarsa</em> (token habis).
        </div>
    </div>

    {{-- Kartu statistik --}}
    <div class="row g-3 mb-4">
        @foreach ([
            ['key' => 'masuk', 'label' => 'MASUK', 'icon' => 'bi-box-arrow-in-right', 'warna' => '#255AF5'],
            ['key' => 'selesai', 'label' => 'SELESAI', 'icon' => 'bi-check-circle', 'warna' => '#198754'],
            ['key' => 'kedaluwarsa', 'label' => 'KEDALUWARSA', 'icon' => 'bi-clock-history', 'warna' => '#dc3545'],
            ['key' => 'hari_ini', 'label' => 'MASUK HARI INI', 'icon' => 'bi-calendar-check', 'warna' => '#0B1437'],
        ] as $kartu)
            <div class="col-6 col-xl-3">
                <div class="card border-0 rounded-4 shadow-sm-custom bg-white h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi {{ $kartu['icon'] }}" style="color: {{ $kartu['warna'] }};"></i>
                            <span class="text-secondary fw-semibold" style="font-size: .68rem; letter-spacing: .5px;">
                                {{ $kartu['label'] }}
                            </span>
                        </div>
                        <h2 class="fw-bold text-dark mb-0 fs-1" data-summary="{{ $kartu['key'] }}">
                            {{ $summary[$kartu['key']] }}
                        </h2>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('monitoring.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <select name="status" class="form-select rounded-3" onchange="this.form.submit()">
                        <option value="">Semua status</option>
                        @foreach ($statusMeta as $value => $meta)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <select name="exam_url_id" class="form-select rounded-3" onchange="this.form.submit()">
                        <option value="">Semua ujian</option>
                        @foreach ($examUrls as $examUrl)
                            <option value="{{ $examUrl->id }}" @selected(($filter['exam_url_id'] ?? null) === $examUrl->id)>
                                {{ $examUrl->exam_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    @if (($filter['status'] ?? null) || ($filter['exam_url_id'] ?? null))
                        <a href="{{ route('monitoring.index') }}" class="btn btn-light border rounded-3 w-100">
                            <i class="bi bi-x-circle me-1"></i> Reset filter
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel sesi --}}
    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            <div id="sessionsEmpty" class="text-center py-5 {{ $sessions->isEmpty() ? '' : 'd-none' }}">
                <i class="bi bi-people text-secondary" style="font-size: 2.5rem;"></i>
                <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada siswa yang masuk</h6>
                <p class="text-secondary small mb-0">
                    Sesi akan muncul di sini setelah siswa memasukkan token di aplikasi.
                </p>
            </div>

            <div class="table-responsive {{ $sessions->isEmpty() ? 'd-none' : '' }}" id="sessionsTableWrap">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                            <th class="fw-semibold border-0">NAMA SISWA</th>
                            <th class="fw-semibold border-0">UJIAN</th>
                            <th class="fw-semibold border-0 text-center">MASUK</th>
                            <th class="fw-semibold border-0 text-center">DURASI</th>
                            <th class="fw-semibold border-0 text-center">STATUS</th>
                            <th class="fw-semibold border-0 text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="sessionsBody">
                        @foreach ($sessions as $session)
                            @php $meta = $statusMeta[$session->status] ?? $statusMeta['masuk']; @endphp
                            <tr data-session-row="{{ $session->id }}">
                                <td>
                                    <div class="fw-semibold text-dark">{{ $session->student_name }}</div>
                                    <div class="text-muted" style="font-size: .7rem;">
                                        {{ $session->subscription?->planOption?->name ?? '-' }}
                                    </div>
                                </td>
                                <td class="small text-secondary">{{ $session->examUrl?->exam_name ?? '-' }}</td>
                                <td class="text-center small text-secondary">
                                    {{ $session->activated_at?->translatedFormat('d M, H:i') ?? '-' }}
                                </td>
                                <td class="text-center small text-secondary" data-duration>
                                    {{ $session->durationInSeconds() === null ? '-' : sprintf('%d mnt %02d dtk', intdiv($session->durationInSeconds(), 60), $session->durationInSeconds() % 60) }}
                                </td>
                                <td class="text-center" data-status>
                                    <span class="badge rounded-pill {{ $meta['badge'] }} px-3 py-2">
                                        <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @if ($session->status === 'masuk')
                                        <form method="POST" action="{{ route('monitoring.end-session', $session) }}"
                                              onsubmit="return confirm('Akhiri sesi {{ $session->student_name }}?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                                                Akhiri
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const feedUrl = @js(route('monitoring.feed'));
        const refreshInfo = document.getElementById('refreshInfo');
        const tbody = document.getElementById('sessionsBody');
        const INTERVAL = 10000;

        const statusStyles = {
            masuk: { label: 'Masuk', badge: 'bg-primary-subtle text-primary', icon: 'bi-box-arrow-in-right' },
            selesai: { label: 'Selesai', badge: 'bg-success-subtle text-success', icon: 'bi-check-circle' },
            kedaluwarsa: { label: 'Kedaluwarsa', badge: 'bg-danger-subtle text-danger', icon: 'bi-clock-history' },
        };

        function badge(status) {
            const meta = statusStyles[status] || statusStyles.masuk;
            return `<span class="badge rounded-pill ${meta.badge} px-3 py-2">
                        <i class="bi ${meta.icon} me-1"></i>${meta.label}
                    </span>`;
        }

        function render(data) {
            // Perbarui kartu statistik.
            Object.entries(data.summary).forEach(([key, value]) => {
                const el = document.querySelector(`[data-summary="${key}"]`);
                if (el) el.textContent = value;
            });

            // Perbarui status & durasi baris yang sudah ada (tanpa menyentuh form).
            data.sessions.forEach((s) => {
                const row = document.querySelector(`[data-session-row="${s.id}"]`);
                if (row) {
                    const statusCell = row.querySelector('[data-status]');
                    if (statusCell) statusCell.innerHTML = badge(s.status);

                    const durCell = row.querySelector('[data-duration]');
                    if (durCell) durCell.textContent = s.duration ?? '-';
                }
            });
        }

        async function poll() {
            try {
                const res = await fetch(feedUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);

                const payload = await res.json();
                render(payload.data);

                refreshInfo.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Terhubung';
                refreshInfo.className = 'badge rounded-pill bg-light text-secondary fw-medium px-3 py-2';
            } catch (e) {
                refreshInfo.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i>Gagal menyegarkan';
                refreshInfo.className = 'badge rounded-pill bg-danger-subtle text-danger fw-medium px-3 py-2';
            }
        }

        setInterval(poll, INTERVAL);
    })();
</script>
@endpush
