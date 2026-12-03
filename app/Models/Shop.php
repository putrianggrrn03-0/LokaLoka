<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Shop extends Model
{
    protected $fillable = [
        'partner_id', 'name', 'slug', 'tagline', 'description', 'city', 'address',
        'logo_path', 'banner_path', 'bank_name', 'bank_account', 'bank_holder', 'shipping_cost', 'cod_enabled', 'ship_mode', 'ship_base', 'ship_per_km', 'free_ship_min',
        'opening_hours', 'instagram', 'whatsapp',
    ];

    protected function casts(): array
    {
        return ['cod_enabled' => 'boolean'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Product::class, 'shop_id', 'product_id');
    }

    /** Hanya toko dari mitra yang sudah disetujui admin. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('partner', fn ($p) => $p->where('status', 'approved'));
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path ? asset('storage/'.$this->logo_path) : null);
    }

    protected function bannerUrl(): Attribute
    {
        return Attribute::get(fn () => $this->banner_path ? asset('storage/'.$this->banner_path) : null);
    }

    public function hasBankInfo(): bool
    {
        return filled($this->bank_name) && filled($this->bank_account) && filled($this->bank_holder);
    }
}
