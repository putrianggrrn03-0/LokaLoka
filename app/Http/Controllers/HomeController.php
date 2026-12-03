<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\PlatformReview;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Shopper;

class HomeController extends Controller
{
    public function index()
    {
        $base = fn () => Product::active()->with(['shop', 'category'])->withAvg('reviews', 'rating');

        $latest = $base()->latest()->take(8)->get();

        // Banner yang sedang tayang, dibatasi sesuai jumlah maksimum tiap posisi.
        $banners = Banner::live()->get()->groupBy('placement')
            ->map(fn ($g, $place) => $g->take(Banner::PLACEMENTS[$place][2] ?? 4)->values());

        return view('home', [
            'banners' => $banners,
            'vouchers' => \App\Http\Controllers\PromoController::availableCoupons()->where('scope', 'platform')->take(3)->values(),
            'categories' => Shopper::categories(),
            'latest' => $latest,
            'picks' => $base()->whereNotIn('products.id', $latest->pluck('id'))->inRandomOrder()->take(4)->get(),
            'platformReviews' => PlatformReview::published()->with('user')->orderByDesc('is_featured')->latest()->take(3)->get(),
            'platformAvg' => (float) PlatformReview::published()->avg('rating'),
            'platformCount' => PlatformReview::published()->count(),
            'shops' => Shop::visible()->withCount('products')->latest()->take(4)->get(),
        ]);
    }
}
