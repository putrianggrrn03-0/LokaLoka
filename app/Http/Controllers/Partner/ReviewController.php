<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Notifier;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Balas ulasan pembeli (hanya ulasan atas produk toko sendiri). */
    public function reply(Request $request, Review $review)
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);
        abort_unless($review->product && $review->product->shop_id === $shop->id, 404);

        $data = $request->validate(['reply' => ['required', 'string', 'max:600', new \App\Rules\NoLinks]]);
        $review->update(['reply' => $data['reply'], 'replied_at' => now()]);

        Notifier::to($review->user, $shop->name.' membalas ulasan Anda', $data['reply'], route('product.show', $review->product->slug, false), 'review');

        return back()->with('success', 'Balasan tersimpan.');
    }

    public function index()
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return view('partner.reviews.index', [
            'reviews' => Review::whereHas('product', fn ($p) => $p->where('shop_id', $shop->id))
                ->with(['user', 'product'])->latest()->paginate(10),
            'avg' => (float) $shop->reviews()->avg('rating'),
            'total' => $shop->reviews()->count(),
        ]);
    }
}
