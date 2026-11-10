<?php

namespace App\Models;

use Database\Factories\ExamTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Token keamanan ujian: Violation Token (token pelanggaran) dan Exit Token (token keluar).
 *
 * - Panjang masing-masing token maksimal 6 karakter.
 * - Violations Token memiliki rotasi otomatis dengan interval 5 menit setelah digunakan.
 * - Exit Token digunakan untuk kebutuhan alur keluar dari mode ujian.
 */
#[Fillable([
    'user_id',
    'exam_url_id',
    'token',
    'type',
    'is_active',
    'used_at',
    'expires_at',
    'rotated_to_id',
    'usage_count',
    'notes',
])]
class ExamToken extends Model
{
    /** @use HasFactory<ExamTokenFactory> */
    use HasFactory;

    public const TYPE_VIOLATION = 'violation';

    public const TYPE_EXIT = 'exit';

    /**
     * Durasi masa aktif token pelanggaran (dalam menit).
     */
    public const VIOLATION_DURATION_MINUTES = 5;

    /**
     * @deprecated gunakan VIOLATION_DURATION_MINUTES
     */
    public const VIOLATION_ROTATION_INTERVAL_MINUTES = 5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
            'usage_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function examUrl(): BelongsTo
    {
        return $this->belongsTo(ExamUrl::class);
    }

    public function rotatedTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rotated_to_id');
    }

    public function rotatedFrom(): HasOne
    {
        return $this->hasOne(self::class, 'rotated_to_id');
    }

    /**
     * Periksa apakah token sudah kedaluwarsa.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at !== null) {
            return $this->expires_at->isPast();
        }

        return false;
    }

    /**
     * Apakah token masih aktif dan dapat digunakan.
     */
    public function isUsable(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    /**
     * Sisa detik sebelum kedaluwarsa.
     */
    public function remainingSeconds(): ?int
    {
        if ($this->expires_at !== null) {
            return max(0, (int) now()->diffInSeconds($this->expires_at, false));
        }

        return null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeViolation($query)
    {
        return $query->where('type', self::TYPE_VIOLATION);
    }

    public function scopeExit($query)
    {
        return $query->where('type', self::TYPE_EXIT);
    }
}
