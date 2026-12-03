<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const STATUS = [
        'open' => ['Menunggu tanggapan penjual', 'pending'],
        'disputed' => ['Menunggu keputusan admin', 'pending'],
        'refunded' => ['Disetujui, dana dikembalikan', 'approved'],
        'rejected' => ['Ditolak', 'rejected'],
        'withdrawn' => ['Dicabut pembeli', 'info'],
    ];

    /** Status yang masih berjalan (pesanan ditahan dan belum bisa diselesaikan). */
    public const ACTIVE = ['open', 'disputed'];

    public const REASONS = [
        'rusak' => 'Barang rusak atau cacat',
        'tidak_sesuai' => 'Barang tidak sesuai pesanan',
        'kurang' => 'Jumlah atau isi paket kurang',
        'tidak_tiba' => 'Paket tidak sampai atau hilang',
        'lainnya' => 'Alasan lain',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public static function newCode(): string
    {
        do {
            $code = 'KP-'.now()->format('ymd').'-'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ComplaintMessage::class)->oldest();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? '';
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }
}
