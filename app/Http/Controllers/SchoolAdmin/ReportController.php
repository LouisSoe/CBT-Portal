<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivationSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Unduh laporan rekap kehadiran dan sesi siswa dalam format CSV (kompatibel penuh dengan Microsoft Excel).
     */
    public function exportAttendance(Request $request): StreamedResponse
    {
        $admin = $request->user();
        $schoolId = (int) $admin->school_id;

        $query = ActivationSession::query()
            ->where(function (Builder $q) use ($schoolId) {
                $q->whereHas('subscription.user', fn (Builder $sub) => $sub->where('school_id', $schoolId))
                    ->orWhereHas('subscription.assignedTo', fn (Builder $sub) => $sub->where('school_id', $schoolId))
                    ->orWhereHas('examUrl', fn (Builder $sch) => $sch->where('school_id', $schoolId));
            })
            ->with(['examUrl', 'subscription.user', 'subscription.assignedTo'])
            ->latest('activated_at');

        if ($request->filled('teacher_id')) {
            $query->whereHas('subscription', fn ($q) => $q->where('user_id', (int) $request->input('teacher_id')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('exam_url_id')) {
            $query->where('exam_url_id', (int) $request->input('exam_url_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('activated_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('activated_at', '<=', $request->input('date_to'));
        }

        $filename = 'rekap_kehadiran_'.($admin->school->slug ?? 'sekolah').'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM agar Microsoft Excel mengenali karakter khusus & utf-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            // Header kolom
            fputcsv($handle, [
                'No',
                'Nama Siswa',
                'Token Digunakan',
                'Nama Ujian',
                'Guru Pengawas',
                'Waktu Aktivasi (Masuk)',
                'Waktu Selesai',
                'Durasi (Menit)',
                'Status Pengerjaan',
                'Alamat IP Siswa',
            ]);

            $no = 1;
            $query->chunk(200, function ($sessions) use ($handle, &$no) {
                foreach ($sessions as $session) {
                    $durasiMenit = $session->completed_at && $session->activated_at
                        ? round($session->activated_at->diffInMinutes($session->completed_at))
                        : '-';

                    fputcsv($handle, [
                        $no++,
                        $session->student_name,
                        $session->token_used,
                        $session->examUrl?->exam_name ?? '-',
                        $session->subscription?->assignedTo?->full_name ?? $session->subscription?->user?->full_name ?? '-',
                        $session->activated_at?->format('Y-m-d H:i:s') ?? '-',
                        $session->completed_at?->format('Y-m-d H:i:s') ?? '-',
                        $durasiMenit,
                        ucfirst($session->status),
                        $session->ip_address ?? '-',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
