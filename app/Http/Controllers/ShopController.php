<?php

namespace App\Http\Controllers;

use App\Models\Shop;

class ShopController extends Controller
{
    /** Direktori semua toko yang disetujui, bisa difilter provinsi/kota. */
    public function index(\Illuminate\Http\Request $request)
    {
        $query = Shop::visible()->with('partner')
            ->withCount(['products' => fn ($p) => $p->where('is_active', true)])
            ->orderBy('name');

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('tagline', 'like', "%{$q}%"));
        }
        if ($province = $request->query('provinsi')) {
            $query->whereHas('partner', fn ($p) => $p->where('province', $province));
        }
        if ($city = $request->query('kota')) {
            $query->where('city', $city);
        }

        return view('shops.index', [
            'shops' => $query->paginate(12)->withQueryString(),
            'search' => $q,
            'province' => $province,
            'city' => $city,
            'provinces' => \App\Models\Partner::where('status', 'approved')->where('type', 'seller')->distinct()->orderBy('province')->pluck('province'),
            'cities' => Shop::visible()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function show(Shop $shop)
    {
        $shop->load('partner');
        abort_unless($shop->partner->isApproved(), 404);

        $products = $shop->products()
            ->where('is_active', true)
            ->with(['shop', 'category'])
            ->withAvg('reviews', 'rating')
            ->latest()
            ->paginate(12);

        return view('shops.show', [
            'shop' => $shop,
            'products' => $products,
            'ratingAvg' => (float) $shop->reviews()->avg('rating'),
            'ratingCount' => $shop->reviews()->count(),
        ]);
    }
}
