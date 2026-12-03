<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Pencairan pendapatan ongkir mitra logistik (terpisah dari pencairan penjual). */
class CourierPayout extends Model
{
    public const STATUS = ['requested' => 'Diajukan', 'paid' => 'Sudah ditransfer', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime', 'amount' => 'integer'];
    }

    public static function newCode(): string
    {
        do {
            $code = 'CP-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'courier_payout_id');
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
