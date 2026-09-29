<?php

namespace App\Models;

use Database\Factories\ExamUrlFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * URL ujian milik guru. Dapat menunjuk ke aplikasi apa pun
 * (Google Form, Kahoot, Quizizz, dsb).
 *
 * URL dibuat di halaman terpisah, TIDAK terikat saat pembelian token.
 */
#[Fillable(['user_id', 'exam_name', 'url', 'is_active', 'notes'])]
class ExamUrl extends Model
{
    /** @use HasFactory<ExamUrlFactory> */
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activationSessions(): HasMany
    {
        return $this->hasMany(ActivationSession::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
