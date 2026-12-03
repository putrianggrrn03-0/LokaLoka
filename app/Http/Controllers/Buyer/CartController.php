<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request, OrderService $orders)
    {
        return view('cart.index', ['cart' => $orders->summary($request->user())]);
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'variant_id' => ['nullable', 'integer'],
        ]);
        $qty = $data['quantity'] ?? 1;

        abort_unless(Product::active()->whereKey($product->id)->exists(), 404);

        $variants = $product->variants()->where('is_active', true)->get();
        $variant = null;
        if ($variants->isNotEmpty()) {
            $variant = $variants->firstWhere('id', (int) ($data['variant_id'] ?? 0));
            if (! $variant) {
                return back()->with('error', 'Pilih varian produk terlebih dahulu.');
            }
            $stock = $variant->stock;
        } else {
            $stock = $product->stock;
        }

        if ($stock < 1) {
            return back()->with('error', 'Maaf, stok produk ini sedang habis.');
        }

        $item = CartItem::firstOrNew(['user_id' => $request->user()->id, 'product_id' => $product->id, 'variant_id' => $variant?->id]);
        $wanted = ($item->exists ? $item->quantity : 0) + $qty;
        $item->quantity = min($wanted, $stock);
        $item->save();

        $note = $wanted > $stock ? " Jumlah disesuaikan dengan stok tersedia ({$stock})." : '';

        if ($request->boolean('buy_now')) {
            return redirect()->route('cart.index')->with('success', 'Produk masuk keranjang.'.$note);
        }

        return back()->with('success', 'Ditambahkan ke keranjang.'.$note);
    }

    /** Ubah jumlah: tombol − / + (op=dec|inc) atau ketik angka langsung (quantity). */
    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'op' => ['nullable', 'in:inc,dec'],
        ]);

        $item->loadMissing(['product', 'variant']);
        $max = max(1, $item->availableStock());
        $qty = (int) $item->quantity;
        $op = $data['op'] ?? null;

        if ($op === 'inc') {
            $qty++;
        } elseif ($op === 'dec') {
            $qty--;
        } elseif (isset($data['quantity'])) {
            $qty = (int) $data['quantity'];
        }

        $new = max(1, min($qty, $max));
        $item->update(['quantity' => $new]);

        if ($qty > $max) {
            return back()->with('warning', "Stok tersedia hanya {$max}, jumlah disesuaikan.");
        }

        return back();
    }

    public function destroy(Request $request, CartItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $item->delete();

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}
