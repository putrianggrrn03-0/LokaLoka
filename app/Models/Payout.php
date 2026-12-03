<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payout extends Model
{
    public const STATUS = ['requested' => 'Diajukan', 'paid' => 'Sudah ditransfer', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

    public static function newCode(): string
    {
        do {
            $code = 'PO-'.now()->format('ymd').'-'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime', 'amount' => 'integer'];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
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
        return ['requested' => 'pending', 'paid' => 'approved', 'rejected' => 'rejected', 'cancelled' => 'rejected'][$this->status] ?? '';
    }
}
