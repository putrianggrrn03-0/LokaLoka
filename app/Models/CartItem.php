<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'variant_id', 'quantity'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** Stok yang tersedia untuk baris ini (varian bila ada, jika tidak stok produk). */
    public function availableStock(): int
    {
        return (int) ($this->variant_id ? ($this->variant?->is_active ? $this->variant->stock : 0) : $this->product?->stock);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
