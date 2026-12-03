<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    public const KINDS = [
        'pengadaan' => 'Pengadaan produk',
        'pendampingan' => 'Pendampingan UMKM',
        'pelatihan' => 'Pelatihan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deadline' => 'date'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ProgramApplication::class);
    }

    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }

    public function isOpen(): bool
    {
        return $this->is_active && (! $this->deadline || $this->deadline->endOfDay()->isFuture());
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString()))
            ->whereHas('partner', fn ($p) => $p->where('status', 'approved'));
    }
}
