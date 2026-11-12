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
 * tidak bisa memanggil API portal. Status: masuk, selesai, kedaluwarsa, diblokir.
 */
#[Fillable([
    'subscription_id',
    'exam_url_id',
    'student_name',
    'token_used',
    'ip_address',
    'user_agent',
    'device_id',
    'activated_at',
    'completed_at',
    'status',
    'violation_count',
    'is_blocked',
    'blocked_at',
    'block_reason',
    'unblocked_at',
    'unblock_reason',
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
            'subscription_id' => 'integer',
            'exam_url_id' => 'integer',
            'activated_at' => 'datetime',
            'completed_at' => 'datetime',
            'violation_count' => 'integer',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'unblocked_at' => 'datetime',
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
     * Apakah siswa saat ini dalam status diblokir permanen.
     */
    public function isBlocked(): bool
    {
        return $this->is_blocked || $this->status === 'diblokir';
    }

    /**
     * Metadata status untuk tampilan UI.
     *
     * @return array{label: string, badge: string, icon: string}
     */
    public function statusBadge(): array
    {
        if ($this->isBlocked()) {
            return [
                'label' => 'Diblokir',
                'badge' => 'bg-danger text-white',
                'icon' => 'bi-shield-slash-fill',
            ];
        }

        return match ($this->status) {
            'masuk' => [
                'label' => 'Masuk',
                'badge' => 'bg-primary-subtle text-primary',
                'icon' => 'bi-box-arrow-in-right',
            ],
            'selesai' => [
                'label' => 'Selesai',
                'badge' => 'bg-success-subtle text-success',
                'icon' => 'bi-check-circle',
            ],
            'kedaluwarsa' => [
                'label' => 'Kedaluwarsa',
                'badge' => 'bg-secondary-subtle text-secondary',
                'icon' => 'bi-clock-history',
            ],
            default => [
                'label' => ucfirst($this->status),
                'badge' => 'bg-secondary-subtle text-secondary',
                'icon' => 'bi-question-circle',
            ],
        };
    }

    /**
     * Durasi pengerjaan dalam detik, atau null bila sesi belum ditutup.
     */
    public function durationInSeconds(): ?int
    {
        if ($this->completed_at === null || $this->activated_at === null) {
            return null;
        }

        return max(0, $this->completed_at->getTimestamp() - $this->activated_at->getTimestamp());
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
