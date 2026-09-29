<?php

namespace App\Models;

use Database\Factories\ActivationSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris per siswa yang memverifikasi token.
 *
 * exam_url_id adalah SNAPSHOT URL aktif saat verifikasi, sehingga riwayat
 * monitoring tetap akurat walaupun guru mengganti URL di tengah ujian.
 *
 * Tidak ada heartbeat: URL tujuan dapat berupa aplikasi pihak ketiga yang
 * tidak bisa memanggil API portal. Status hanya masuk/selesai/kedaluwarsa.
 */
#[Fillable([
    'subscription_id',
    'exam_url_id',
    'student_name',
    'token_used',
    'ip_address',
    'user_agent',
    'activated_at',
    'completed_at',
    'status',
])]
class ActivationSession extends Model
{
    /** @use HasFactory<ActivationSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function examUrl(): BelongsTo
    {
        return $this->belongsTo(ExamUrl::class);
    }

    /**
     * Durasi pengerjaan dalam detik, atau null bila sesi belum ditutup.
     */
    public function durationInSeconds(): ?int
    {
        if ($this->completed_at === null) {
            return null;
        }

        return $this->activated_at->diffInSeconds($this->completed_at);
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
