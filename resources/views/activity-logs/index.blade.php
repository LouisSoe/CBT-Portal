@extends('layouts.app')

@section('title', 'Log Aktivitas')

@php
    $actionMeta = [
        'create_exam_url' => ['label' => 'URL Ditambah', 'badge' => 'bg-primary-subtle text-primary', 'icon' => 'bi-plus-circle'],
        'update_exam_url' => ['label' => 'URL Diubah', 'badge' => 'bg-secondary-subtle text-secondary', 'icon' => 'bi-pencil'],
        'delete_exam_url' => ['label' => 'URL Dihapus', 'badge' => 'bg-danger-subtle text-danger', 'icon' => 'bi-trash'],
        'activate_exam_url' => ['label' => 'URL Diaktifkan', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-broadcast'],
        'deactivate_exam_url' => ['label' => 'URL Dilepas', 'badge' => 'bg-warning-subtle text-warning-emphasis', 'icon' => 'bi-pause-circle'],
        'student_activated' => ['label' => 'Siswa Masuk', 'badge' => 'bg-primary-subtle text-primary', 'icon' => 'bi-box-arrow-in-right'],
        'student_completed' => ['label' => 'Siswa Selesai', 'badge' => 'bg-success-subtle text-success', 'icon' => 'bi-check-circle'],
        'end_session' => ['label' => 'Sesi Diakhiri', 'badge' => 'bg-warning-subtle text-warning-emphasis', 'icon' => 'bi-stop-circle'],
        'end_all_sessions' => ['label' => 'Semua Sesi Diakhiri', 'badge' => 'bg-warning-subtle text-warning-emphasis', 'icon' => 'bi-stop-circle'],
    ];
@endphp

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-midnight fs-3 mb-1">Log Aktivitas</h1>
        <p class="text-secondary mb-0">Riwayat tindakan Anda dan aktivitas siswa yang masuk ujian.</p>
    </div>

    <div class="card border-0 rounded-4 shadow-sm-custom bg-white">
        <div class="card-body p-4">
            @if ($logs->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-clock-history text-secondary" style="font-size: 2.5rem;"></i>
                    <h6 class="fw-bold text-dark mt-3 mb-1">Belum ada aktivitas</h6>
                    <p class="text-secondary small mb-0">
                        Aktivitas seperti menambah URL ujian dan siswa yang masuk akan tercatat di sini.
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="min-width: 650px;">
                        <thead>
                            <tr class="text-secondary" style="font-size: .75rem; letter-spacing: .5px;">
                                <th class="fw-semibold border-0" style="min-width: 140px;">WAKTU</th>
                                <th class="fw-semibold border-0" style="min-width: 180px;">AKTIVITAS</th>
                                <th class="fw-semibold border-0" style="min-width: 250px;">KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                @php
                                    $meta = $actionMeta[$log->action_type]
                                        ?? ['label' => strtoupper($log->action_type), 'badge' => 'bg-light text-secondary', 'icon' => 'bi-dot'];
                                @endphp
                                <tr>
                                    <td class="small text-secondary text-nowrap">
                                        {{ $log->created_at?->translatedFormat('d M Y') }}
                                        <div class="text-muted" style="font-size: .7rem;">
                                            {{ $log->created_at?->format('H:i:s') }} WIB
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill {{ $meta['badge'] }} px-3 py-2">
                                            <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="small text-dark">{{ $log->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
