<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rfq extends Model
{
    public const STATUS = [
        'open' => 'Menunggu penawaran',
        'quoted' => 'Sudah ditawar',
        'accepted' => 'Disepakati',
        'declined' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['quoted_at' => 'datetime', 'quote_price' => 'integer'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'requester_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'target_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'open' => 'pending',
            'quoted' => 'info',
            'accepted' => 'approved',
            'declined', 'cancelled' => 'rejected',
            default => '',
        };
    }

    public function getTotalQuoteAttribute(): ?int
    {
        return $this->quote_price === null ? null : $this->quote_price * $this->qty;
    }
}
