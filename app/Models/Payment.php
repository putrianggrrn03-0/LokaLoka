<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const STATUS = ['pending' => 'Menunggu pembayaran', 'paid' => 'Dibayar', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'cancelled' => 'Dibatalkan'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime', 'amount' => 'integer', 'order_ids' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return ['pending' => 'pending', 'paid' => 'approved', 'expired' => 'rejected', 'failed' => 'rejected', 'cancelled' => 'rejected'][$this->status] ?? '';
    }

    /** Masih bisa dibayar: berstatus pending dan belum lewat batas waktu. */
    public function isActive(): bool
    {
        return $this->status === 'pending' && $this->redirect_url && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
