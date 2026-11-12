<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'subscription_id',
    'user_id',
    'order_id',
    'type',
    'extra_minutes',
    'extra_students',
    'amount',
    'status',
    'payment_method',
    'va_number',
    'paid_at',
    'notes',
])]
class SubscriptionAddon extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
            'extra_minutes' => 'integer',
            'extra_students' => 'integer',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'emergency_extension' => 'Perpanjangan Darurat (+5 Menit Gratis)',
            'extra_duration' => "Tambah Durasi (+{$this->extra_minutes} Menit)",
            'extra_students' => "Tambah Kuota (+{$this->extra_students} Siswa)",
            'upgrade_unlimited' => 'Upgrade ke Kuota Tanpa Batas (Unlimited)',
            'combo' => 'Top-up Durasi (+'.$this->extra_minutes.' Menit) & Kuota ('.($this->extra_students === 0 ? 'Unlimited' : '+'.$this->extra_students.' Siswa').')',
            default => 'Addon Token',
        };
    }
}
