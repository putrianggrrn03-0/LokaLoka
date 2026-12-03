<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    /** status => [label, kelas badge] */
    public const STATUS = [
        'ready' => ['Menunggu dijemput kurir', 'pending'],
        'picked_up' => ['Paket dijemput', 'info'],
        'in_transit' => ['Dalam perjalanan', 'info'],
        'out_for_delivery' => ['Sedang diantar ke penerima', 'info'],
        'delivered' => ['Terkirim', 'approved'],
        'failed' => ['Gagal diantar', 'rejected'],
        'returned' => ['Dikembalikan ke penjual', 'rejected'],
    ];

    /** Urutan yang boleh dipilih kurir mitra pada pembaruan status. */
    public const FLOW = ['picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'failed', 'returned'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['picked_up_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courierPartner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'courier_partner_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->latest('created_at')->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? '';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['delivered', 'returned'], true);
    }
}
