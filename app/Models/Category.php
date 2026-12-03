<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Nama ikon (lihat resources/views/components/icon.blade.php). */
    public function getIconAttribute(): string
    {
        return match ($this->slug) {
            'makanan' => 'bag',
            'minuman' => 'coffee',
            'kriya' => 'tool',
            'fashion' => 'tag',
            'pertanian' => 'layers',
            'herbal' => 'heart',
            'rumah' => 'home',
            default => 'globe',
        };
    }
}
