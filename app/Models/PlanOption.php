<?php

namespace App\Models;

use Database\Factories\PlanOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket langganan.
 *
 * Mendukung model berjenjang:
 * - One-time per sesi dengan batasan kapasitas siswa (max_students).
 * - Lisensi institusi tahunan sekolah (annual_school).
 */
#[Fillable(['name', 'duration_hours', 'max_students', 'billing_type', 'price', 'is_active', 'description'])]
class PlanOption extends Model
{
    /** @use HasFactory<PlanOptionFactory> */
    use HasFactory;

    public const BILLING_ONE_TIME = 'one_time';

    public const BILLING_ANNUAL_SCHOOL = 'annual_school';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'max_students' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isAnnualSchool(): bool
    {
        return $this->billing_type === self::BILLING_ANNUAL_SCHOOL;
    }

    public function isOneTime(): bool
    {
        return $this->billing_type === self::BILLING_ONE_TIME;
    }

    public function isUnlimitedStudents(): bool
    {
        return $this->max_students === null;
    }

    public function quotaLabel(): string
    {
        if ($this->isUnlimitedStudents()) {
            return 'Tanpa Batas Siswa';
        }

        return "Maks. {$this->max_students} Siswa";
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOneTime($query)
    {
        return $query->where('billing_type', self::BILLING_ONE_TIME);
    }

    public function scopeAnnualSchool($query)
    {
        return $query->where('billing_type', self::BILLING_ANNUAL_SCHOOL);
    }
}
