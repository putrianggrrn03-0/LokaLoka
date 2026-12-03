@extends('layouts.panel')
@section('title', $product ? 'Ubah Produk' : 'Tambah Produk')

@section('panel')
@php $v = fn ($key, $default = '') => old($key, $product?->{$key} ?? $default); @endphp
<x-back :href="route('partner.products.index')" label="Kembali ke produk" />
<div class="main-head">
    <div>
        <span class="eyebrow">Penjualan</span>
        <h1>{{ $product ? 'Ubah produk' : 'Tambah produk' }}</h1>
    </div>
</div>

<form class="panel" method="POST" enctype="multipart/form-data"
      action="{{ $product ? route('partner.products.update', $product->id) : route('partner.products.store') }}">
    @csrf
    @if($product) @method('PUT') @endif

    <div class="field">
        <label for="name">Nama produk</label>
        <input id="name" type="text" name="name" value="{{ $v('name') }}" required>
    </div>

    <div class="row">
        <div class="field">
            <label for="category_id">Kategori</label>
            <select id="category_id" name="category_id" required>
                <option value="">Pilih kategori</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((int) $v('category_id') === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="origin_city">Kota asal produk</label>
            <input id="origin_city" type="text" name="origin_city" value="{{ $v('origin_city', $shop->city) }}">
        </div>
    </div>

    <div class="field">
        <label for="description">Deskripsi produk</label>
        <textarea id="description" name="description" required>{{ $v('description') }}</textarea>
    </div>

    <div class="field">
        <label for="story">Cerita di balik produk</label>
        <textarea id="story" name="story" placeholder="Siapa yang membuatnya? Bagaimana prosesnya? Apa yang membuatnya istimewa?">{{ $v('story') }}</textarea>
        <div class="hint">Every local product has a story. Cerita membuat pembeli lebih percaya dan terhubung.</div>
    </div>

    <div class="row-3">
        <div class="field">
            <label for="price">Harga (Rp)</label>
            <input id="price" type="number" name="price" value="{{ $v('price') }}" min="100">
        </div>
        <div class="field">
            <label for="stock">Stok</label>
            <input id="stock" type="number" name="stock" value="{{ $v('stock', 0) }}" min="0">
        </div>
        <div class="field">
            <label for="unit">Satuan</label>
            <input id="unit" type="text" name="unit" value="{{ $v('unit', 'pcs') }}" required>
        </div>
    </div>

    <div class="row-3">
        <div class="field">
            <label for="weight_grams">Berat (gram)</label>
            <input id="weight_grams" type="number" name="weight_grams" value="{{ $v('weight_grams', 0) }}" min="0" required>
        </div>
        <div class="field">
            <label for="wholesale_price">Harga grosir (Rp)</label>
            <input id="wholesale_price" type="number" name="wholesale_price" value="{{ $v('wholesale_price') }}" min="100">
            <div class="hint">Opsional. Harus lebih rendah dari harga biasa.</div>
        </div>
        <div class="field">
            <label for="min_wholesale_qty">Min. qty grosir</label>
            <input id="min_wholesale_qty" type="number" name="min_wholesale_qty" value="{{ $v('min_wholesale_qty') }}" min="2">
        </div>
    </div>

    @php
        $varRows = old('variants') ?? ($product ? $product->variants->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'sku' => $x->sku, 'price' => $x->price, 'stock' => $x->stock, 'is_active' => $x->is_active])->all() : []);
    @endphp
    <div class="field">
        <label>Varian produk (opsional)</label>
        <div class="hint" style="margin-bottom:.6rem">Mis. ukuran, rasa, atau warna. Tiap varian punya harga dan stok sendiri. Jika diisi, kolom harga, stok, dan harga grosir di atas diabaikan (harga tampil "mulai dari" varian termurah).</div>
        @error('variants')<div class="notice bad" style="margin-bottom:.6rem">{{ $message }}</div>@enderror
        <div id="var-rows"></div>
        <button class="btn sm outline" type="button" id="var-add"><x-icon name="plus" :size="14" /> Tambah varian</button>
    </div>
    <template id="var-tpl">
        <div class="row-3 var-row" style="align-items:end;margin-bottom:.5rem;grid-template-columns:2fr 1fr 1fr auto">
            <input type="hidden" data-f="id">
            <div class="field" style="margin:0"><label>Nama varian</label><input type="text" data-f="name" maxlength="60" placeholder="Mis. 250 gram"></div>
            <div class="field" style="margin:0"><label>Harga (Rp)</label><input type="number" data-f="price" min="100"></div>
            <div class="field" style="margin:0"><label>Stok</label><input type="number" data-f="stock" min="0"></div>
            <div style="display:flex;gap:.5rem;align-items:center;padding-bottom:.6rem">
                <label style="margin:0;font-weight:400;white-space:nowrap"><input type="checkbox" data-f="is_active" value="1"> Aktif</label>
                <button type="button" class="link-danger" data-del aria-label="Hapus varian"><x-icon name="trash" :size="15" /></button>
            </div>
            <input type="hidden" data-f="sku">
        </div>
    </template>

    <div class="field">
        <label for="image">Foto produk</label>
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <div class="hint">JPG, PNG, atau WebP, maksimal 2 MB. Gunakan foto terang dengan latar bersih.</div>
        @if($product?->image_url)<img src="{{ $product->image_url }}" alt="" style="width:120px;margin-top:.7rem;border-radius:10px;border:1px solid var(--line)">@endif
    </div>

    <div class="field check">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))>
        <label for="is_active" style="margin:0;font-weight:400">Tampilkan produk di katalog</label>
    </div>

    <div class="actions">
        <button class="btn" type="submit">{{ $product ? 'Simpan perubahan' : 'Tambah produk' }}</button>
        <a class="btn outline" href="{{ route('partner.products.index') }}">Batal</a>
    </div>
</form>
@push('scripts')
<script>
(function () {
    var rows = @json(array_values($varRows));
    var box = document.getElementById('var-rows'), tpl = document.getElementById('var-tpl'), n = 0;
    function add(d) {
        d = d || {};
        var node = tpl.content.firstElementChild.cloneNode(true), i = n++;
        node.querySelectorAll('[data-f]').forEach(function (el) {
            var f = el.dataset.f; el.name = 'variants[' + i + '][' + f + ']';
            if (f === 'is_active') { el.checked = d.is_active === undefined ? true : !!(d.is_active && d.is_active !== '0'); }
            else if (d[f] !== undefined && d[f] !== null) { el.value = d[f]; }
        });
        node.querySelector('[data-del]').addEventListener('click', function () { node.remove(); });
        box.appendChild(node);
    }
    rows.forEach(add);
    document.getElementById('var-add').addEventListener('click', function () { add(); });
})();
</script>
@endpush
@endsection
