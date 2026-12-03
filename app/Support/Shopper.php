<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\Category;

/** Data ringan untuk header/kartu produk, dihitung sekali per request. */
class Shopper
{
    private static array $memo = [];

    public static function wishIds(): array
    {
        $user = auth()->user();
        if (! $user || ! $user->isBuyer()) {
            return [];
        }

        return self::$memo['w'.$user->id] ??= array_map('intval', $user->wishlist()->pluck('products.id')->all());
    }

    public static function wished(int $productId): bool
    {
        return in_array($productId, self::wishIds(), true);
    }

    public static function cartCount(): int
    {
        $user = auth()->user();
        if (! $user || ! $user->isBuyer()) {
            return 0;
        }

        return self::$memo['c'.$user->id] ??= (int) CartItem::where('user_id', $user->id)->sum('quantity');
    }

    public static function unread(int $userId): int
    {
        try {
            return self::$memo['n'.$userId] ??= \App\Models\AppNotification::where('user_id', $userId)->whereNull('read_at')->count();
        } catch (\Throwable $e) {
            return 0; // tabel belum dimigrasi
        }
    }

    public static function categories()
    {
        return self::$memo['cat'] ??= Category::orderBy('name')->get();
    }
}
