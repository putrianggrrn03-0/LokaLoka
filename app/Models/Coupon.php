<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    public const TYPES = ['percent' => 'Persen (%)', 'fixed' => 'Nominal (Rp)', 'free_shipping' => 'Gratis ongkir'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $code) ?? '');
    }

    public function getBenefitAttribute(): string
    {
        $cap = $this->max_discount ? ' (maks. Rp '.number_format($this->max_discount, 0, ',', '.').')' : '';

        return match ($this->type) {
            'percent' => $this->value.'%'.$cap,
            'fixed' => 'Rp '.number_format($this->value, 0, ',', '.'),
            'free_shipping' => 'Gratis ongkir'.$cap,
            default => '',
        };
    }

    public function getStateAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Berakhir';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Belum mulai';
        }
        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return 'Habis';
        }

        return 'Aktif';
    }
}
