<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    /** Posisi tayang: label, ukuran gambar yang disarankan, jumlah tampil maksimum. */
    public const PLACEMENTS = [
        'hero' => ['Slider utama (beranda atas)', '1200 × 480 px', 6],
        'side' => ['Kartu samping slider (berganti otomatis)', '600 × 300 px', 6],
        'tiles' => ['Deretan 4 kartu promo', '480 × 300 px', 4],
        'strip' => ['Banner lebar tengah halaman (berganti otomatis)', '1200 × 240 px', 6],
        'bottom' => ['Banner lebar bawah halaman (berganti otomatis)', '1200 × 300 px', 6],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    /** Sedang tayang: aktif dan berada dalam periode. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')->orderByDesc('id');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => asset('storage/'.$this->image_path));
    }

    /** Tautan aman: hanya alamat internal ("/…") atau http(s). */
    public static function safeLink(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        return preg_match('#^https?://#i', $url) ? $url : null;
    }

    public function getStateAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Dijadwalkan';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Berakhir';
        }

        return 'Tayang';
    }
}
