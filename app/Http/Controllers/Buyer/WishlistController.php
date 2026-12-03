<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = $request->user()->wishlist()
            ->where('products.is_active', true)
            ->whereHas('shop.partner', fn ($p) => $p->where('status', 'approved'))
            ->with(['shop', 'category'])
            ->withAvg('reviews', 'rating')
            ->orderByPivot('created_at', 'desc')
            ->paginate(12);

        return view('wishlist.index', compact('products'));
    }

    public function toggle(Request $request, Product $product)
    {
        $result = $request->user()->wishlist()->toggle($product->id);
        $added = ! empty($result['attached']);

        return back()->with('success', $added ? 'Disimpan ke wishlist.' : 'Dihapus dari wishlist.');
    }
}
