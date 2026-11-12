<?php

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Sekolah / Institusi penyelenggara ujian.
 */
#[Fillable([
    'name',
    'npsn',
    'city',
    'logo_path',
    'slug',
    'is_active',
    'student_quota',
    'subscription_status',
    'subscription_expires_at',
])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'student_quota' => 'integer',
            'subscription_expires_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(User::class)->where('is_school_admin', false);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->where('is_school_admin', true);
    }

    public function examUrls(): HasMany
    {
        return $this->hasMany(ExamUrl::class);
    }

    /**
     * Apakah langganan sekolah saat ini aktif dan belum kedaluwarsa.
     */
    public function hasActiveSubscription(): bool
    {
        if ($this->subscription_status !== self::STATUS_ACTIVE) {
            return false;
        }

        if ($this->subscription_expires_at !== null) {
            return $this->subscription_expires_at->isFuture();
        }

        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
