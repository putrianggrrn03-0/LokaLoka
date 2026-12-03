<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS = [
        'pending_payment' => 'Menunggu pembayaran',
        'awaiting_confirmation' => 'Menunggu konfirmasi',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
            'commission_paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function payout(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** True bila ada komplain yang masih berjalan; pesanan ditahan sampai ada keputusan. */
    public function hasActiveComplaint(): bool
    {
        return $this->complaints()->whereIn('status', Complaint::ACTIVE)->exists();
    }

    /** Pengiriman terbaru (pesanan bisa dikirim ulang bila paket gagal/dikembalikan). */
    public function shipment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /** Paket terakhir gagal diantar / dikembalikan: penjual harus kirim ulang atau mengembalikan dana. */
    public function hasDeliveryProblem(): bool
    {
        return $this->status === 'shipped' && in_array($this->shipment?->status, ['failed', 'returned'], true);
    }

    /**
     * Bagian penjual dari pesanan ini: total dibayar − komisi + potongan kupon platform (ditanggung Lokaloka)
     * − ongkir yang diteruskan ke kurir mitra Lokaloka (courier_fee, 0 bila bukan kurir mitra atau bukan bayar online).
     */
    public function getSellerNetAttribute(): int
    {
        return (int) ($this->total - $this->commission_amount + ($this->discount_by === 'platform' ? $this->discount : 0) - $this->courier_fee);
    }

    /**
     * Uang COD yang harus disetor kurir mitra ke penjual: total yang ditagih ke pembeli dikurangi ongkir
     * (ongkir menjadi hak kurir, termasuk bagian yang digratiskan toko).
     */
    public function getCodRemitDueAttribute(): int
    {
        return (int) max(0, $this->total - $this->shipping_cost - $this->shipping_subsidy);
    }

    /** Bagian kurir mitra: ongkir kotor − potongan platform. */
    public function getCourierNetAttribute(): int
    {
        return (int) max(0, $this->courier_fee - $this->courier_commission);
    }

    public function courierPayout(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CourierPayout::class, 'courier_payout_id');
    }

    public function isCod(): bool
    {
        return $this->payment_method === 'cod';
    }

    public function isGateway(): bool
    {
        return $this->payment_method === 'gateway';
    }

    public function getMethodLabelAttribute(): string
    {
        return ['bank_transfer' => 'Transfer bank', 'gateway' => 'Bayar online', 'cod' => 'Bayar di tempat (COD)'][$this->payment_method] ?? $this->payment_method;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Kelas CSS badge sesuai status. */
    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'pending_payment', 'awaiting_confirmation' => 'pending',
            'processing', 'shipped' => 'info',
            'completed' => 'approved',
            'cancelled' => 'rejected',
            default => '',
        };
    }
}
