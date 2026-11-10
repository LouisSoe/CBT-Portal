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
#[Fillable(['name', 'npsn', 'city', 'logo_path', 'slug', 'is_active'])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
