<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Partner extends Model
{
    public const TYPES = [
        'seller' => 'Mitra Penjual',
        'logistics' => 'Mitra Logistik',
    ];

    public const TYPE_HINTS = [
        'seller' => 'UMKM atau penjual: punya toko digital, jual produk, kelola stok dan pesanan.',
        'logistics' => 'Layani pengiriman untuk toko dan pembeli Lokaloka.',
    ];

    public const PROVINCES = ['Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku', 'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Tengah', 'Papua Pegunungan', 'Papua Selatan'];

    public const STATUS = [
        'pending' => 'Menunggu verifikasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'suspended' => 'Ditangguhkan',
    ];

    protected $fillable = [
        'user_id', 'type', 'business_name', 'contact_phone', 'province', 'city',
        'address', 'description', 'status', 'review_note', 'reviewed_at',
        'bank_name', 'bank_account', 'bank_holder',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function hasBankInfo(): bool
    {
        return filled($this->bank_name) && filled($this->bank_account) && filled($this->bank_holder);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
