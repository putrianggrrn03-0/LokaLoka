<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUse;
use App\Models\User;
use Illuminate\Support\Collection;

class CouponService
{
    /**
     * Hitung potongan kupon untuk keranjang.
     *
     * @param  Collection<int, object>  $groups  objek berisi shop, subtotal, shipping
     * @return array{ok: bool, message: ?string, discounts: array<int, array{product: int, ship: int}>, total: int}
     */
    public function evaluate(?Coupon $c, User $user, Collection $groups): array
    {
        $fail = fn (string $m) => ['ok' => false, 'message' => $m, 'discounts' => [], 'total' => 0];

        if (! $c) {
            return $fail('Kode kupon tidak ditemukan.');
        }
        if (! $c->is_active) {
            return $fail('Kupon ini sedang tidak aktif.');
        }
        if ($c->starts_at?->isFuture()) {
            return $fail('Kupon ini belum berlaku.');
        }
        if ($c->ends_at?->isPast()) {
            return $fail('Kupon ini sudah berakhir.');
        }
        if ($c->quota !== null && $c->used_count >= $c->quota) {
            return $fail('Kuota kupon ini sudah habis.');
        }
        $used = CouponUse::where('coupon_id', $c->id)->where('user_id', $user->id)->whereNotNull('batch')->distinct()->count('batch');
        if ($used >= $c->per_user_limit) {
            return $fail('Anda sudah memakai kupon ini.');
        }

        $eligible = $c->scope === 'shop' ? $groups->filter(fn ($g) => $g->shop->id === $c->shop_id)->values() : $groups->values();
        if ($eligible->isEmpty()) {
            return $fail('Kupon ini hanya berlaku untuk produk dari toko '.($c->shop?->name ?? 'tertentu').'.');
        }

        $base = (int) $eligible->sum('subtotal');
        if ($base < $c->min_subtotal) {
            return $fail('Belanja minimal Rp '.number_format($c->min_subtotal, 0, ',', '.').' untuk memakai kupon ini.');
        }

        $remaining = $c->max_discount ? (int) $c->max_discount : PHP_INT_MAX;
        $out = [];

        if ($c->type === 'percent') {
            foreach ($eligible as $g) {
                $d = min(intdiv((int) $g->subtotal * (int) $c->value, 100), $remaining, (int) $g->subtotal);
                $out[$g->shop->id] = ['product' => $d, 'ship' => 0];
                $remaining -= $d;
            }
        } elseif ($c->type === 'fixed') {
            $total = min((int) $c->value, $base, $remaining);
            $given = 0;
            foreach ($eligible as $i => $g) {
                $d = $i === $eligible->count() - 1 ? $total - $given : intdiv($total * (int) $g->subtotal, $base);
                $d = min($d, (int) $g->subtotal);
                $out[$g->shop->id] = ['product' => $d, 'ship' => 0];
                $given += $d;
            }
        } else { // free_shipping
            foreach ($eligible as $g) {
                $d = min((int) $g->shipping, $remaining);
                $out[$g->shop->id] = ['product' => 0, 'ship' => $d];
                $remaining -= $d;
            }
        }

        $total = (int) collect($out)->sum(fn ($x) => $x['product'] + $x['ship']);
        if ($total <= 0) {
            return $fail('Kupon ini tidak memberi potongan pada keranjang Anda.');
        }

        return ['ok' => true, 'message' => null, 'discounts' => $out, 'total' => $total];
    }

    public function find(?string $code): ?Coupon
    {
        $code = Coupon::normalize((string) $code);

        return $code === '' ? null : Coupon::with('shop')->where('code', $code)->first();
    }
}
