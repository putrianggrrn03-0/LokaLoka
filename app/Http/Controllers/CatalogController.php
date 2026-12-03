<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Shopper;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::active()->with(['shop', 'category'])->withAvg('reviews', 'rating');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($slug = $request->query('kategori')) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $slug));
        }

        if ($city = $request->query('kota')) {
            $query->where('origin_city', $city);
        }

        if ($request->boolean('grosir')) {
            $query->whereNotNull('wholesale_price');
        }

        match ($request->query('urut')) {
            'termurah' => $query->orderBy('price'),
            'termahal' => $query->orderByDesc('price'),
            default => $query->latest(),
        };

        return view('catalog.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Shopper::categories(),
            'cities' => Product::active()->select('origin_city')->distinct()->orderBy('origin_city')->pluck('origin_city'),
            'filters' => [
                'q' => $search,
                'kategori' => $request->query('kategori'),
                'kota' => $request->query('kota'),
                'urut' => $request->query('urut'),
                'grosir' => $request->boolean('grosir'),
            ],
        ]);
    }

    public function show(Product $product)
    {
        abort_unless(Product::active()->whereKey($product->id)->exists(), 404);

        $product->load(['shop.partner', 'category']);

        $related = Product::active()
            ->with(['shop', 'category'])
            ->withAvg('reviews', 'rating')
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->latest()
            ->take(4)
            ->get();

        return view('catalog.show', [
            'product' => $product,
            'related' => $related,
            'reviews' => $product->reviews()->with('user')->latest()->take(10)->get(),
            'ratingAvg' => (float) $product->reviews()->avg('rating'),
            'ratingCount' => $product->reviews()->count(),
            'sold' => (int) OrderItem::where('product_id', $product->id)
                ->whereHas('order', fn ($o) => $o->where('status', 'completed'))
                ->sum('qty'),
        ]);
    }
}
