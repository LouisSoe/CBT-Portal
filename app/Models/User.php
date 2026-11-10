<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun guru portal. Terpisah dari database CBT Edupongo.
 */
#[Fillable(['username', 'full_name', 'email', 'phone', 'password', 'role', 'status', 'email_verified_at', 'school_id', 'is_school_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_TEACHER = 'teacher';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SCHOOL = 'school';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_school_admin' => 'boolean',
            'school_id' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function examUrls(): HasMany
    {
        return $this->hasMany(ExamUrl::class);
    }

    public function setting(): HasOne
    {
        return $this->hasOne(TeacherSetting::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin();
    }

    public function isSchoolAdmin(): bool
    {
        return in_array($this->role, ['school', 'school_admin'], true)
            || ((bool) $this->is_school_admin && $this->school_id !== null);
    }

    public function isSchool(): bool
    {
        return $this->isSchoolAdmin();
    }
}
