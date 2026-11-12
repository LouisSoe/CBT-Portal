<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Kampanye Promosi / Event Marketing.
 */
#[Fillable([
    'name',
    'code',
    'type',
    'description',
    'banner_message',
    'duration_hours',
    'max_students',
    'plan_option_id',
    'max_claims',
    'claimed_count',
    'starts_at',
    'ends_at',
    'is_active',
])]
class PromotionalCampaign extends Model
{
    use HasFactory;

    public const TYPE_REGISTRATION_TRIAL = 'registration_trial';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'duration_hours' => 'integer',
            'max_students' => 'integer',
            'max_claims' => 'integer',
            'claimed_count' => 'integer',
        ];
    }

    public function planOption(): BelongsTo
    {
        return $this->belongsTo(PlanOption::class);
    }

    /**
     * Apakah kampanye saat ini aktif dan memenuhi semua syarat (waktu dan kuota klaim).
     */
    public function isLive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && now()->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at !== null && now()->gt($this->ends_at)) {
            return false;
        }

        if ($this->max_claims !== null && $this->claimed_count >= $this->max_claims) {
            return false;
        }

        return true;
    }

    public function hasQuota(): bool
    {
        return $this->max_claims === null || $this->claimed_count < $this->max_claims;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at === null || now()->gte($this->starts_at);
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null && now()->gt($this->ends_at);
    }

    /**
     * Metadata status badge untuk tampilan UI.
     *
     * @return array{label: string, badge: string, icon: string}
     */
    public function statusBadge(): array
    {
        if (! $this->is_active) {
            return [
                'label' => 'Nonaktif',
                'badge' => 'bg-secondary-subtle text-secondary',
                'icon' => 'bi-pause-circle',
            ];
        }

        if ($this->starts_at !== null && now()->lt($this->starts_at)) {
            return [
                'label' => 'Akan Datang',
                'badge' => 'bg-info-subtle text-info-emphasis',
                'icon' => 'bi-calendar-event',
            ];
        }

        if ($this->ends_at !== null && now()->gt($this->ends_at)) {
            return [
                'label' => 'Berakhir',
                'badge' => 'bg-danger-subtle text-danger',
                'icon' => 'bi-x-circle',
            ];
        }

        if ($this->max_claims !== null && $this->claimed_count >= $this->max_claims) {
            return [
                'label' => 'Kuota Penuh',
                'badge' => 'bg-warning-subtle text-warning-emphasis',
                'icon' => 'bi-slash-circle',
            ];
        }

        return [
            'label' => 'Sedang Berjalan',
            'badge' => 'bg-success-subtle text-success',
            'icon' => 'bi-check-circle-fill',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRegistrationTrial($query)
    {
        return $query->where('type', self::TYPE_REGISTRATION_TRIAL);
    }

    public function scopeLive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_claims')
                    ->orWhereRaw('claimed_count < max_claims');
            });
    }
}
