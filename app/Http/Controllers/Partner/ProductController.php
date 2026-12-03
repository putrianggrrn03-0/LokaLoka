<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private function shop(): Shop
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return $shop;
    }

    private function own(Product $product): Product
    {
        abort_unless($product->shop_id === $this->shop()->id, 403);

        return $product;
    }

    /** Baris varian yang diisi (baris tanpa nama dianggap kosong). */
    private function variantRows(Request $request): array
    {
        return collect((array) $request->input('variants', []))
            ->filter(fn ($v) => is_array($v) && trim((string) ($v['name'] ?? '')) !== '')
            ->values()->all();
    }

    private function rules(bool $hasVariants = false): array
    {
        return [
            'variants' => ['nullable', 'array', 'max:20'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:60', new \App\Rules\NoLinks],
            'variants.*.sku' => ['nullable', 'string', 'max:40'],
            'variants.*.price' => ['nullable', 'integer', 'min:100', 'max:1000000000'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'name' => ['required', 'string', 'max:150', new \App\Rules\NoLinks],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:3000', new \App\Rules\NoLinks],
            'story' => ['nullable', 'string', 'max:3000'],
            'price' => [$hasVariants ? 'nullable' : 'required', 'integer', 'min:100', 'max:1000000000'],
            'wholesale_price' => $hasVariants ? ['nullable'] : ['nullable', 'integer', 'min:100', 'lt:price'],
            'min_wholesale_qty' => $hasVariants ? ['nullable'] : ['nullable', 'integer', 'min:2', 'required_with:wholesale_price'],
            'stock' => [$hasVariants ? 'nullable' : 'required', 'integer', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:30'],
            'weight_grams' => ['required', 'integer', 'min:0', 'max:1000000'],
            'origin_city' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Simpan varian: baris ber-id diperbarui, baris baru dibuat, baris yang dihapus dilepas dari keranjang.
     * Harga & stok produk mengikuti varian aktif.
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $keep = [];

        foreach ($rows as $i => $row) {
            $payload = [
                'name' => trim($row['name']),
                'sku' => $row['sku'] ?? null,
                'price' => (int) ($row['price'] ?? 0),
                'stock' => (int) ($row['stock'] ?? 0),
                'is_active' => ! empty($row['is_active']),
                'sort' => $i,
            ];
            $id = (int) ($row['id'] ?? 0);
            if ($id && $existing->has($id)) {
                $existing[$id]->update($payload);
                $keep[] = $id;
            } else {
                $keep[] = $product->variants()->create($payload)->id;
            }
        }

        $removed = $existing->keys()->diff($keep)->all();
        if ($removed) {
            CartItem::whereIn('variant_id', $removed)->delete();
            ProductVariant::whereIn('id', $removed)->delete();
        }

        $product->syncFromVariants();
    }

    private function validateVariants(Request $request, array $rows): void
    {
        foreach ($rows as $i => $row) {
            if (! isset($row['price']) || $row['price'] === '' || ! isset($row['stock']) || $row['stock'] === '') {
                throw \Illuminate\Validation\ValidationException::withMessages(['variants' => 'Setiap varian wajib punya harga dan stok (baris '.($i + 1).').']);
            }
        }
        if ($rows && ! collect($rows)->contains(fn ($r) => ! empty($r['is_active']))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['variants' => 'Aktifkan minimal satu varian.']);
        }
    }

    public function index()
    {
        $products = $this->shop()->products()->with('category')->latest()->paginate(10);

        return view('partner.products.index', compact('products'));
    }

    public function create()
    {
        return view('partner.products.form', [
            'product' => null,
            'categories' => Category::orderBy('name')->get(),
            'shop' => $this->shop(),
        ]);
    }

    public function store(Request $request)
    {
        $shop = $this->shop();
        $rows = $this->variantRows($request);
        $data = $request->validate($this->rules((bool) $rows));
        $this->validateVariants($request, $rows);
        unset($data['variants']);
        if ($rows) {
            $data['price'] = (int) collect($rows)->min('price');
            $data['stock'] = (int) collect($rows)->sum('stock');
            $data['wholesale_price'] = $data['min_wholesale_qty'] = null;
        }

        $data['shop_id'] = $shop->id;
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $data['origin_city'] = $data['origin_city'] ?: $shop->city;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);

        $product = Product::create($data);
        if ($rows) {
            $this->syncVariants($product, $rows);
        }

        return redirect()->route('partner.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('partner.products.form', [
            'product' => $this->own($product),
            'categories' => Category::orderBy('name')->get(),
            'shop' => $this->shop(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $this->own($product);
        $rows = $this->variantRows($request);
        $data = $request->validate($this->rules((bool) $rows));
        $this->validateVariants($request, $rows);
        unset($data['variants']);
        if ($rows) {
            $data['price'] = (int) collect($rows)->min('price');
            $data['stock'] = (int) collect($rows)->sum('stock');
            $data['wholesale_price'] = $data['min_wholesale_qty'] = null;
        }

        $data['origin_city'] = $data['origin_city'] ?: $this->shop()->city;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);

        $product->update($data);
        if ($rows) {
            $this->syncVariants($product, $rows);
        } elseif ($product->variants()->exists()) {
            // Semua varian dihapus: kembali ke produk tunggal.
            CartItem::where('product_id', $product->id)->whereNotNull('variant_id')->delete();
            $product->variants()->delete();
        }

        return redirect()->route('partner.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->own($product);

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return redirect()->route('partner.products.index')->with('success', 'Produk dihapus.');
    }
}
