@extends('layouts.app')
@section('title', 'Keranjang')

@section('content')
<div class="container page-pad" id="cart-page">
    <x-back :href="route('catalog')" label="Lanjut belanja" />
    <h1 class="page-title">Keranjang belanja</h1>

    @if($cart->groups->isEmpty())
        <div class="empty">
            <x-icon name="cart" :size="40" />
            <p style="margin:.8rem 0 1.2rem">Keranjang Anda masih kosong.</p>
            <a class="btn" href="{{ route('catalog') }}">Mulai belanja</a>
        </div>
    @else
        <div class="cart-layout">
            <div>
                @foreach($cart->groups as $g)
                    <section class="panel cart-group">
                        <div class="cart-shop">
                            <x-avatar :src="$g->shop->logo_url" :name="$g->shop->name" :size="28" />
                            <a href="{{ route('shop.show', $g->shop->slug) }}">{{ $g->shop->name }}</a>
                            <span class="muted small" style="font-weight:400">{{ $g->shop->city }}</span>
                        </div>

                        @foreach($g->lines as $l)
                            <div class="cart-line">
                                <a class="cart-thumb" href="{{ route('product.show', $l->product->slug) }}">
                                    @if($l->product->image_url)
                                        <img src="{{ $l->product->image_url }}" alt="{{ $l->product->name }}">
                                    @else
                                        <div class="ph ph-{{ $l->product->id % 4 }}"><x-icon :name="$l->product->category->icon" :size="26" /></div>
                                    @endif
                                </a>
                                <div>
                                    <a class="cart-name" href="{{ route('product.show', $l->product->slug) }}">{{ $l->product->name }}</a>
                                    @if($l->variant)<div class="small muted">Varian: <b>{{ $l->variant->name }}</b></div>@endif
                                    <div class="small muted">
                                        @rp($l->unit) / {{ $l->product->unit }}
                                        @if(! $l->variant && $l->unit < $l->product->price)<span class="badge approved" style="margin-left:.3rem">Harga grosir</span>@endif
                                    </div>
                                    @if(! $l->variant && $l->product->wholesale_price && $l->unit >= $l->product->price)
                                        <div class="small" style="color:var(--primary)">Beli {{ $l->product->min_wholesale_qty }}+ hanya @rp($l->product->wholesale_price) / {{ $l->product->unit }}</div>
                                    @endif
                                    @unless($l->available)
                                        <div style="margin-top:.4rem"><span class="badge rejected">Tidak tersedia / stok kurang (sisa {{ $l->item->availableStock() }})</span></div>
                                    @endunless

                                    <div class="cart-ctrl">
                                        <form method="POST" action="{{ route('cart.update', $l->item->id) }}" class="qty-form">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Perbarui</button>
                                            <div class="qty">
                                                <button type="submit" name="op" value="dec" aria-label="Kurangi jumlah" @disabled($l->qty <= 1)>−</button>
                                                <input type="number" name="quantity" value="{{ $l->qty }}" min="1" max="{{ max(1, $l->item->availableStock()) }}" aria-label="Jumlah {{ $l->product->name }}" inputmode="numeric" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                                                <button type="submit" name="op" value="inc" aria-label="Tambah jumlah" @disabled($l->qty >= max(1, $l->item->availableStock()))>+</button>
                                            </div>
                                        </form>
                                        @if($l->item->availableStock() > 0 && $l->item->availableStock() <= 10)
                                            <span class="small muted">Sisa {{ $l->item->availableStock() }}</span>
                                        @endif
                                        <form method="POST" action="{{ route('cart.remove', $l->item->id) }}">
                                            @csrf @method('DELETE')
                                            <button class="link-danger" type="submit"><x-icon name="trash" :size="15" /> Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="cart-sub">@rp($l->subtotal)</div>
                            </div>
                        @endforeach

                        <div class="cart-foot">
                            <span class="muted">Ongkir</span>
                            <span class="muted small">dihitung saat checkout sesuai alamat</span>
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="panel summary">
                <h3>Ringkasan belanja</h3>
                <div class="sum-row"><span class="muted">Subtotal ({{ $cart->count }} barang)</span><span>@rp($cart->subtotal)</span></div>
                <div class="sum-row"><span class="muted">Ongkir</span><span class="muted small">dihitung di checkout</span></div>
                <div class="sum-row total"><span>Subtotal</span><span>@rp($cart->subtotal)</span></div>

                @if($cart->ok)
                    <a class="btn lg block" href="{{ route('checkout.show') }}" style="margin-top:1rem">Lanjut ke checkout</a>
                @else
                    <div class="notice bad" style="margin-top:1rem">Ada produk yang tidak tersedia atau stoknya kurang. Ubah jumlah atau hapus produk tersebut.</div>
                @endif
                @if($cart->groups->count() > 1)
                    <p class="muted small" style="margin:.8rem 0 0">Belanja dari beberapa toko akan dibuat sebagai satu pesanan per toko.</p>
                @endif
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Tombol − / + memperbarui keranjang tanpa memuat ulang seluruh halaman. Tanpa JavaScript tetap berfungsi (form biasa).
document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.classList || !form.classList.contains('qty-form') || !window.fetch || !window.DOMParser) { return; }
    e.preventDefault();
    var data = new FormData(form);
    if (e.submitter && e.submitter.name) { data.append(e.submitter.name, e.submitter.value); }
    form.classList.add('busy');
    fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.text(); })
        .then(function (html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var next = doc.getElementById('cart-page'), cur = document.getElementById('cart-page');
            if (!next || !cur) { throw new Error('no page'); }
            cur.innerHTML = next.innerHTML;
            var nh = doc.querySelector('.sh-actions'), ch = document.querySelector('.sh-actions');
            if (nh && ch) { ch.innerHTML = nh.innerHTML; }
            var flash = doc.querySelector('main .flash.warning, main .flash.error');
            var old = document.querySelector('main .flash.live');
            if (old) { old.remove(); }
            if (flash) { flash.classList.add('live'); cur.insertBefore(flash, cur.firstChild); }
        })
        .catch(function () { form.submit(); });
});
</script>
@endpush
