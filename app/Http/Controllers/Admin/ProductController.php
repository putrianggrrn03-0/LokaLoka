<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['shop.partner', 'category'])->latest();

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $status = $request->query('status');
        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'disembunyikan') {
            $query->where('is_active', false);
        } elseif ($status === 'habis') {
            $query->where('stock', '<', 1);
        }

        if ($request->filled('kategori')) {
            $query->where('category_id', (int) $request->query('kategori'));
        }
        if ($request->filled('toko')) {
            $query->where('shop_id', (int) $request->query('toko'));
        }

        return view('admin.products.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'shops' => Shop::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'q' => $search,
                'status' => $status,
                'kategori' => $request->query('kategori'),
                'toko' => $request->query('toko'),
            ],
        ]);
    }

    /** Sembunyikan / tampilkan produk (moderasi tanpa menghapus data). */
    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        $state = $product->is_active ? 'menampilkan' : 'menyembunyikan';
        AdminLog::record('product.toggle', "Admin {$state} produk \"{$product->name}\"", 'product', $product->id);

        return back()->with('success', 'Produk "'.$product->name.'" '.($product->is_active ? 'ditampilkan kembali.' : 'disembunyikan dari katalog.'));
    }

    public function destroy(Product $product)
    {
        $name = $product->name;

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        AdminLog::record('product.delete', "Menghapus produk \"{$name}\"", 'product', null);

        return back()->with('success', "Produk \"{$name}\" dihapus.");
    }
}
