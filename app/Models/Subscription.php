<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pembelian token oleh guru.
 *
 * Satu subscription menghasilkan SATU token yang dipakai bersama
 * oleh seluruh siswa dalam satu kelas. Token tidak terikat perangkat,
 * tanpa kuota aktivasi, dan berlaku sampai token_expired_at.
 */
#[Fillable([
    'user_id',
    'plan_option_id',
    'order_id',
    'token',
    'token_expired_at',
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
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function planOption(): BelongsTo
    {
        return $this->belongsTo(PlanOption::class);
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
     * Token masih sah dipakai: sudah lunas dan belum melewati masa berlaku.
     */
    public function isTokenUsable(): bool
    {
        if (! $this->isPaid() || ! $this->token) {
            return false;
        }

        return $this->token_expired_at !== null && $this->token_expired_at->isFuture();
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
}
