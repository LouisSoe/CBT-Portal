<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pembelian token oleh guru atau school admin.
 *
 * Satu subscription menghasilkan SATU token yang dipakai bersama
 * oleh seluruh siswa dalam satu kelas. Token tidak terikat perangkat,
 * tanpa kuota aktivasi, dan berlaku sampai token_expired_at.
 *
 * Bila school admin membeli token untuk guru, kolom assigned_to_user_id
 * diisi dengan ID guru penerima. user_id tetap berisi ID school admin.
 */
#[Fillable([
    'user_id',
    'assigned_to_user_id',
    'exam_url_id',
    'plan_option_id',
    'max_students',
    'order_id',
    'token',
    'token_expired_at',
    'scheduled_start_at',
    'scheduled_end_at',
    'status',
    'payment_method',
    'va_number',
    'amount',
    'paid_at',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token_expired_at' => 'datetime',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
            'max_students' => 'integer',
        ];
    }

    /** Pembeli token (bisa guru biasa atau school admin). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Guru penerima yang diassign oleh school admin.
     * NULL berarti guru membeli sendiri atau belum diassign.
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Token ini dibeli oleh school admin (bukan oleh guru sendiri).
     */
    public function isPurchasedBySchool(): bool
    {
        return $this->assigned_to_user_id !== null;
    }

    /**
     * Pemilik efektif token: guru penerima jika ada, atau pembeli.
     */
    public function effectiveUser(): User
    {
        return $this->assignedTo ?? $this->user;
    }

    public function planOption(): BelongsTo
    {
        return $this->belongsTo(PlanOption::class);
    }

    public function examUrl(): BelongsTo
    {
        return $this->belongsTo(ExamUrl::class);
    }

    public function activationSessions(): HasMany
    {
        return $this->hasMany(ActivationSession::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Apakah token ini merupakan bonus trial / uji coba gratis.
     */
    public function isTrial(): bool
    {
        return $this->payment_method === 'trial_bonus' || (float) $this->amount === 0.0;
    }

    /**
     * Token masih sah dipakai: sudah lunas dan belum melewati masa berlaku.
     */
    public function isTokenUsable(): bool
    {
        if (! $this->isPaid() || ! $this->token) {
            return false;
        }

        if ($this->token_expired_at === null) {
            return true;
        }

        return $this->token_expired_at->isFuture();
    }

    /**
     * Kapasitas maksimal siswa yang diizinkan untuk subscription ini.
     */
    public function maxStudents(): ?int
    {
        return $this->max_students ?? $this->planOption?->max_students;
    }

    public function quotaLabel(): string
    {
        $max = $this->maxStudents();

        return $max === null ? 'Siswa Tak Terbatas' : "Maks. {$max} Siswa";
    }

    /**
     * Apakah token ini memiliki kuota siswa tak terbatas.
     */
    public function isUnlimitedStudents(): bool
    {
        return $this->maxStudents() === null;
    }

    /**
     * Hitung jumlah siswa unik yang telah masuk menggunakan subscription ini.
     */
    public function uniqueStudentsCount(): int
    {
        return (int) $this->activationSessions()
            ->distinct()
            ->count('student_name');
    }

    /**
     * Periksa apakah kuota siswa baru sudah tercapai.
     */
    public function hasReachedStudentQuota(): bool
    {
        $max = $this->maxStudents();
        if ($max === null) {
            return false;
        }

        return $this->uniqueStudentsCount() >= $max;
    }

    /**
     * Apakah ujian memiliki jadwal mulai yang ditentukan.
     */
    public function isScheduled(): bool
    {
        return $this->scheduled_start_at !== null;
    }

    /**
     * Apakah waktu sekarang sudah memasuki / melewati jam mulai ujian.
     */
    public function hasStarted(): bool
    {
        if (! $this->scheduled_start_at) {
            return true;
        }

        return now()->gte($this->scheduled_start_at);
    }

    /**
     * Status jadwal ujian untuk tampilan UI.
     *
     * @return array{label: string, badge: string, icon: string}
     */
    public function scheduleBadge(): array
    {
        if (! $this->isPaid()) {
            return [
                'label' => 'Belum Dibayar',
                'badge' => 'bg-warning-subtle text-warning-emphasis',
                'icon' => 'bi-hourglass-split',
            ];
        }

        if (! $this->scheduled_start_at && ! $this->token_expired_at) {
            return [
                'label' => 'Belum Dijadwalkan',
                'badge' => 'bg-warning-subtle text-warning-emphasis',
                'icon' => 'bi-calendar-plus',
            ];
        }

        if ($this->token_expired_at && $this->token_expired_at->isPast()) {
            return [
                'label' => 'Selesai',
                'badge' => 'bg-secondary-subtle text-secondary',
                'icon' => 'bi-check-all',
            ];
        }

        if ($this->scheduled_start_at && now()->lt($this->scheduled_start_at)) {
            return [
                'label' => 'Terjadwal',
                'badge' => 'bg-primary-subtle text-primary',
                'icon' => 'bi-calendar-event',
            ];
        }

        return [
            'label' => '',
            'badge' => 'bg-success-subtle text-success',
            'icon' => 'bi-play-circle',
        ];
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
}
