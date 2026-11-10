@extends('layouts.app')

@section('title', 'Jadwal Ujian Sekolah')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold text-midnight fs-3 mb-1">Jadwal Ujian Sekolah</h1>
            <p class="text-secondary mb-0">Kelola dan pantau seluruh jadwal ujian sekolah yang akan dilaksanakan.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('school.subscriptions.plans') }}" class="btn btn-primary rounded-3 px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Jadwalkan Ujian Baru</span>
            </a>
        </div>
    </div>

    {{-- Navigasi Bulan & Kalender --}}
    <div class="row g-4">
        <div class="col-12 col-xl-9">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white overflow-hidden">
                <div class="card-body p-4">
                    {{-- Header Navigator --}}
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <h4 class="fw-bold text-dark mb-0 fs-5">
                                {{ $currentMonth->translatedFormat('F Y') }}
                            </h4>
                            <span class="badge rounded-pill bg-light text-secondary border ms-2">
                                {{ $examsByDate->flatten()->count() }} Ujian Sekolah Bulan Ini
                            </span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('school.schedules.index', ['month' => $prevMonth]) }}"
                               class="btn btn-sm btn-outline-secondary rounded-3 px-2 py-1" title="Bulan Sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                            <a href="{{ route('school.schedules.index') }}"
                               class="btn btn-sm btn-outline-primary rounded-3 px-3 py-1">
                                Hari Ini
                            </a>
                            <a href="{{ route('school.schedules.index', ['month' => $nextMonth]) }}"
                               class="btn btn-sm btn-outline-secondary rounded-3 px-2 py-1" title="Bulan Selanjutnya">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Petunjuk Klik --}}
                    <div class="text-muted small mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-cursor text-primary"></i>
                        <span>Klik pada tanggal mana saja untuk melihat detail atau <strong>menambahkan ujian sekolah baru</strong> di tanggal tersebut.</span>
                    </div>

                    {{-- Grid Kalender --}}
                    <div class="calendar-grid border rounded-3 overflow-hidden" style="display: flex; flex-direction: column;">
                        {{-- Nama Hari --}}
                        <div class="calendar-header-row bg-light text-secondary fw-semibold text-center small py-2 border-bottom" style="display: grid; grid-template-columns: repeat(7, 1fr);">
                            <div>Sen</div>
                            <div>Sel</div>
                            <div>Rab</div>
                            <div>Kam</div>
                            <div>Jum</div>
                            <div>Sab</div>
                            <div>Min</div>
                        </div>

                        {{-- Sel Hari --}}
                        @php
                            $loopDay = $startOfGrid->copy();
                        @endphp
                        <div class="calendar-days-grid" style="display: grid; grid-template-columns: repeat(7, 1fr);">
                            @while ($loopDay->lte($endOfGrid))
                                @php
                                    $dateKey = $loopDay->format('Y-m-d');
                                    $isCurrentMonth = $loopDay->month === $currentMonth->month;
                                    $isToday = $loopDay->isToday();
                                    $dayExams = $examsByDate->get($dateKey, collect());

                                    // Serialisasi ujian untuk modal JS
                                    $examsJson = $dayExams->map(function ($sub) {
                                        $meta = $sub->scheduleBadge();
                                        $startAt = $sub->scheduled_start_at ?? $sub->paid_at ?? $sub->created_at;
                                        $endAt = $sub->scheduled_end_at ?? $sub->token_expired_at ?? ($startAt ? $startAt->copy()->addHours($sub->planOption?->duration_hours ?? 1) : null);
                                        return [
                                            'order_id' => $sub->order_id,
                                            'exam_title' => $sub->examUrl?->exam_name ?? $sub->planOption?->name ?? 'Ujian',
                                            'exam_url' => $sub->examUrl?->url,
                                            'plan_name' => $sub->planOption?->name ?? 'Paket Ujian',
                                            'duration_hours' => $sub->planOption?->duration_hours ?? 1,
                                            'token' => $sub->token,
                                            'is_paid' => $sub->isPaid(),
                                            'status' => $sub->status,
                                            'status_label' => $meta['label'],
                                            'status_badge' => $meta['badge'],
                                            'start_time' => $startAt?->format('H:i') ?? '-',
                                            'end_time' => $endAt?->format('H:i') ?? '-',
                                            'teacher_name' => $sub->assignedTo?->full_name ?? 'Belum diassign',
                                            'is_assigned' => $sub->assigned_to_user_id !== null,
                                            'detail_url' => route('school.subscriptions.show', $sub->order_id),
                                        ];
                                    })->values()->toJson();
                                @endphp

                                @php
                                    $isPastDate = $loopDay->isBefore(today());
                                @endphp
                                <div class="calendar-cell p-2 border-end border-bottom {{ ! $isCurrentMonth ? 'bg-light-subtle text-muted opacity-60' : '' }} {{ $isToday ? 'cell-today' : '' }}"
                                     style="min-height: 105px; cursor: pointer;"
                                     data-date="{{ $dateKey }}"
                                     data-is-past="{{ $isPastDate ? '1' : '0' }}"
                                     data-formatted-date="{{ $loopDay->translatedFormat('l, d F Y') }}"
                                     data-exams="{{ $examsJson }}"
                                     onclick="handleDayClick(this)">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="day-number fw-bold {{ $isToday ? 'today-pill' : ($isCurrentMonth ? 'text-dark' : 'text-muted') }}">
                                            {{ $loopDay->day }}
                                        </span>
                                        @if ($dayExams->isNotEmpty())
                                            <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size: .65rem;">
                                                {{ $dayExams->count() }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="calendar-events-list">
                                        @foreach ($dayExams->take(2) as $exam)
                                            @php
                                                $badge = $exam->scheduleBadge();
                                                $startAt = $exam->scheduled_start_at ?? $exam->paid_at ?? $exam->created_at;
                                                $endAt = $exam->scheduled_end_at ?? $exam->token_expired_at ?? ($startAt ? $startAt->copy()->addHours($exam->planOption?->duration_hours ?? 1) : null);
                                                $examTitle = $exam->examUrl?->exam_name ?? $exam->planOption?->name ?? 'Ujian';
                                            @endphp
                                            <div class="event-pill badge {{ $badge['badge'] }} text-truncate w-100 text-start py-1 px-1 mb-1"
                                                 title="{{ $examTitle }}: {{ $startAt?->format('H:i') }} - {{ $endAt?->format('H:i') }}">
                                                <i class="bi bi-clock me-1"></i>{{ $startAt?->format('H:i') }} {{ $examTitle }}
                                            </div>
                                        @endforeach

                                        @if ($dayExams->count() > 2)
                                            <div class="text-muted text-center" style="font-size: .7rem;">
                                                +{{ $dayExams->count() - 2 }} lainnya
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @php
                                    $loopDay->addDay();
                                @endphp
                            @endwhile
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Widget Ujian Mendatang --}}
        <div class="col-12 col-xl-3">
            <div class="card border-0 rounded-4 shadow-sm-custom bg-white mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-secondary fw-semibold small mb-0" style="letter-spacing: .5px;">
                            UJIAN MENDATANG
                        </h6>
                        <i class="bi bi-clock-history text-muted"></i>
                    </div>

                    @if ($upcomingExams->isEmpty())
                        <div class="text-center py-4">
                            <i class="bi bi-calendar-check text-muted" style="font-size: 2rem;"></i>
                            <div class="text-secondary small mt-2">Tidak ada ujian mendatang yang terjadwal.</div>
                        </div>
                    @else
                        <div class="d-flex flex-column gap-3">
                            @foreach ($upcomingExams as $item)
                                @php
                                    $meta = $item->scheduleBadge();
                                    $itemTitle = $item->examUrl?->exam_name ?? $item->planOption?->name ?? 'Ujian';
                                @endphp
                                <div class="p-3 rounded-3 border bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <div class="fw-semibold text-dark small text-truncate me-2" title="{{ $itemTitle }}">{{ $itemTitle }}</div>
                                        @if (! empty($meta['label']))
                                            <span class="badge rounded-pill {{ $meta['badge'] }}" style="font-size: .65rem;">
                                                {{ $meta['label'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted small" style="font-size: .75rem;">
                                        <i class="bi bi-calendar me-1"></i>{{ $item->scheduled_start_at?->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-muted small" style="font-size: .75rem;">
                                        <i class="bi bi-clock me-1"></i>{{ $item->scheduled_start_at?->format('H:i') }} - {{ $item->scheduled_end_at?->format('H:i') }} WIB
                                    </div>
                                    @if ($item->examUrl?->url)
                                        <div class="small mt-1 text-truncate" style="font-size: .75rem;">
                                            <a href="{{ $item->examUrl->url }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none" title="{{ $item->examUrl->url }}">
                                                <i class="bi bi-link-45deg me-1"></i>{{ $item->examUrl->url }}
                                            </a>
                                        </div>
                                    @endif
                                    @if ($item->assignedTo)
                                        <div class="text-secondary small mt-1 text-truncate" style="font-size: .75rem;">
                                            <i class="bi bi-person me-1"></i>{{ $item->assignedTo->full_name }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Detail Jadwal Tanggal --}}
    <div class="modal fade" id="scheduleDetailModal" tabindex="-1" aria-labelledby="scheduleDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom pb-3">
                    <div>
                        <h5 class="modal-title fw-bold text-midnight" id="scheduleDetailModalLabel">Jadwal Ujian Sekolah</h5>
                        <div class="text-secondary small" id="modalFormattedDate">--</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="modalExamsContainer">
                        {{-- Konten ujian atau empty state akan disisipkan via JavaScript --}}
                    </div>
                </div>
                <div class="modal-footer border-top pt-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">
                        Tutup
                    </button>
                    <a href="#" id="modalAddExamBtn" class="btn btn-primary rounded-3 px-3 fw-semibold align-items-center gap-2">
                        <i class="bi bi-plus-lg"></i>
                        <span>Jadwalkan Ujian Baru</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .calendar-grid {
        display: flex;
        flex-direction: column;
    }
    .calendar-header-row {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
    }
    .calendar-days-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
    }
    .calendar-cell {
        min-height: 110px;
        cursor: pointer;
        transition: background-color .15s ease-in-out;
    }
    .calendar-cell:hover {
        background-color: #f1f5fd !important;
    }
    .cell-today {
        background-color: #f6f9ff;
    }
    .today-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        background-color: #255AF5;
        color: #fff;
        border-radius: 50%;
        font-size: .8rem;
    }
    .event-pill {
        font-size: .72rem;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>
@endpush

@push('scripts')
<script>
    const planBaseUrl = @js(route('school.subscriptions.plans'));
    let scheduleModalInstance = null;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function copyScheduleToken(btn, token) {
        const performCopy = () => {
            const originalHtml = btn.innerHTML;
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-success');
            btn.innerHTML = '<i class="bi bi-check2"></i> <span>Tersalin!</span>';
            setTimeout(() => {
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-primary');
                btn.innerHTML = originalHtml;
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(token).then(performCopy).catch(() => {
                fallbackCopy(token);
                performCopy();
            });
        } else {
            fallbackCopy(token);
            performCopy();
        }
    }

    function fallbackCopy(text) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        try {
            document.execCommand('copy');
        } catch (e) {
            console.error('Fallback copy failed', e);
        }
        document.body.removeChild(textarea);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('scheduleDetailModal');
        scheduleModalInstance = new bootstrap.Modal(modalEl);
    });

    function handleDayClick(element) {
        const dateKey = element.dataset.date;
        const formattedDate = element.dataset.formattedDate;
        const isPast = element.dataset.isPast === '1';
        const exams = JSON.parse(element.dataset.exams || '[]');

        document.getElementById('modalFormattedDate').textContent = formattedDate;

        // Kontrol tombol "Jadwalkan Ujian Baru": Hilangkan jika tanggal sudah terlewat
        const addBtn = document.getElementById('modalAddExamBtn');
        if (isPast) {
            addBtn.classList.add('d-none');
            addBtn.classList.remove('d-inline-flex');
            addBtn.style.setProperty('display', 'none', 'important');
        } else {
            addBtn.classList.remove('d-none');
            addBtn.classList.add('d-inline-flex');
            addBtn.style.removeProperty('display');
            addBtn.href = planBaseUrl + '?date=' + encodeURIComponent(dateKey);
        }

        const container = document.getElementById('modalExamsContainer');
        container.innerHTML = '';

        if (exams.length === 0) {
            if (isPast) {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-calendar-x text-secondary fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Tidak Ada Ujian Terjadwal</h6>
                        <p class="text-secondary small mb-0">Tanggal ini sudah terlewat sehingga tidak dapat menjadwalkan ujian baru.</p>
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="bi bi-calendar-plus text-primary fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Ujian Terjadwal</h6>
                        <p class="text-secondary small mb-3">Tidak ada jadwal pelaksanaan ujian sekolah pada tanggal ini.</p>
                        <p class="text-muted small mb-0">Klik tombol <strong>"Jadwalkan Ujian Baru"</strong> di bawah untuk membeli token kelas di tanggal ini.</p>
                    </div>
                `;
            }
        } else {
            let html = '<div class="d-flex flex-column gap-3">';
            exams.forEach((exam) => {
                const statusBadgeHtml = exam.status_label
                    ? `<span class="badge rounded-pill ${exam.status_badge}">${escapeHtml(exam.status_label)}</span>`
                    : '';

                const examUrlHtml = exam.exam_url
                    ? `<a href="${escapeHtml(exam.exam_url)}" target="_blank" rel="noopener noreferrer" class="text-primary text-break text-decoration-none fw-medium">${escapeHtml(exam.exam_url)} <i class="bi bi-box-arrow-up-right small ms-1"></i></a>`
                    : `<span class="text-muted fst-italic">Belum ada URL</span>`;

                html += `
                    <div class="p-3 rounded-3 border bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="fw-bold text-dark fs-6">${escapeHtml(exam.exam_title)}</span>
                                <span class="text-muted small ms-1">(${escapeHtml(exam.plan_name)})</span>
                            </div>
                            ${statusBadgeHtml}
                        </div>

                        <div class="text-secondary small mb-2">
                            <i class="bi bi-clock me-1 text-primary"></i><strong>${escapeHtml(exam.start_time)} - ${escapeHtml(exam.end_time)} WIB</strong>
                        </div>

                        <div class="d-flex flex-column gap-1 small mb-2">
                            <div>
                                <i class="bi bi-person me-1 text-muted"></i>Guru: 
                                <span class="${exam.is_assigned ? 'text-dark fw-semibold' : 'text-warning-emphasis bg-warning-subtle px-2 py-0.5 rounded'}">
                                    ${escapeHtml(exam.teacher_name)}
                                </span>
                            </div>
                            <div class="text-break">
                                <i class="bi bi-link-45deg me-1 text-secondary"></i><span class="text-secondary me-1">URL Soal:</span>${examUrlHtml}
                            </div>
                        </div>

                        ${exam.token ? `
                            <div class="p-2 rounded-3 bg-white border d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                                    <i class="bi bi-key-fill text-warning"></i>
                                    <span class="text-dark small font-monospace fw-semibold text-truncate">${escapeHtml(exam.token)}</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 rounded-2 d-inline-flex align-items-center gap-1 flex-shrink-0" onclick="copyScheduleToken(this, '${escapeHtml(exam.token)}')">
                                    <i class="bi bi-clipboard"></i>
                                    <span>Salin</span>
                                </button>
                            </div>
                        ` : ''}

                        <div class="text-end mt-2">
                            <a href="${escapeHtml(exam.detail_url)}" class="btn btn-sm btn-link text-primary p-0 text-decoration-none">
                                Lihat Detail Pesanan <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            container.innerHTML = html;
        }

        scheduleModalInstance.show();
    }
</script>
@endpush

