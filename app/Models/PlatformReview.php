<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ulasan pengguna untuk platform Lokaloka (bukan ulasan produk). */
class PlatformReview extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'replied_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public static function roleLabelFor(User $u): string
    {
        return match ($u->role) {
            'buyer' => 'Pembeli',
            'seller' => 'Penjual',
            'logistics' => 'Kurir',
            default => 'Pengguna',
        };
    }
}
