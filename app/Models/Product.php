<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'shop_id', 'category_id', 'name', 'slug', 'description', 'story', 'price',
        'wholesale_price', 'min_wholesale_qty', 'stock', 'unit', 'weight_grams',
        'origin_city', 'image_path', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'wholesale_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    /** Samakan stok dan harga "mulai dari" produk dengan varian aktifnya (stok = jumlah semua varian). */
    public function syncFromVariants(): void
    {
        $active = $this->variants()->where('is_active', true)->get();
        if ($active->isNotEmpty()) {
            $this->forceFill(['stock' => (int) $active->sum('stock'), 'price' => (int) $active->min('price'), 'wholesale_price' => null, 'min_wholesale_qty' => null])->save();
        }
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Produk aktif milik toko yang sudah disetujui. Dipakai semua halaman publik. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('products.is_active', true)
            ->whereHas('shop.partner', fn ($p) => $p->where('status', 'approved'));
    }

    /** Harga satuan untuk jumlah tertentu: harga grosir berlaku bila qty mencapai minimum. */
    public function priceFor(int $qty, ?ProductVariant $variant = null): int
    {
        if ($variant) {
            return (int) $variant->price; // produk bervarian: harga grosir tidak berlaku
        }

        if ($this->wholesale_price && $this->min_wholesale_qty && $qty >= $this->min_wholesale_qty) {
            return (int) $this->wholesale_price;
        }

        return (int) $this->price;
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? asset('storage/'.$this->image_path) : null);
    }

    protected function priceFormatted(): Attribute
    {
        return Attribute::get(fn () => 'Rp '.number_format($this->price, 0, ',', '.'));
    }

    protected function wholesalePriceFormatted(): Attribute
    {
        return Attribute::get(fn () => $this->wholesale_price
            ? 'Rp '.number_format($this->wholesale_price, 0, ',', '.')
            : null);
    }
}
