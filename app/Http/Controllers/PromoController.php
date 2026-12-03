<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Coupon;
use App\Models\CouponUse;

class PromoController extends Controller
{
    /** Pusat kupon & promo (publik). */
    public function index()
    {
        $coupons = self::availableCoupons();
        $usedByMe = auth()->check()
            ? CouponUse::where('user_id', auth()->id())->selectRaw('coupon_id, count(*) as c')->groupBy('coupon_id')->pluck('c', 'coupon_id')
            : collect();

        return view('promo.index', [
            'platform' => $coupons->where('scope', 'platform')->values(),
            'shopCoupons' => $coupons->where('scope', 'shop')->values(),
            'usedByMe' => $usedByMe,
            'strip' => Banner::live()->where('placement', 'strip')->first(),
        ]);
    }

    /** Hitung klik lalu arahkan ke tautan banner (hanya tautan aman). */
    public function go(Banner $banner)
    {
        $link = Banner::safeLink($banner->link_url);
        abort_unless($link && $banner->is_active, 404);
        $banner->increment('clicks');

        return redirect()->to($link);
    }

    /** Kupon yang sedang bisa dipakai (aktif, dalam periode, kuota tersisa). */
    public static function availableCoupons()
    {
        return Coupon::with('shop')
            ->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($w) => $w->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'))
            ->orderByRaw("scope = 'platform' desc")->orderByDesc('id')->get();
    }
}
