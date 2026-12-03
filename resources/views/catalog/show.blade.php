@extends('layouts.app')
@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit($product->description, 150))

@section('content')
@php
    $user = auth()->user();
    $isBuyer = $user && $user->isBuyer();
    $variants = $product->variants()->where('is_active', true)->get();
    $hasVariants = $variants->isNotEmpty();
    $inStock = $product->stock > 0;
    $nextUrl = '/produk/'.$product->slug;
@endphp
<div class="container page-pad" style="padding-bottom:0">
    <x-back :href="route('catalog')" />
    <div class="crumbs" style="margin:0">
        <a href="{{ route('home') }}">Beranda</a> / <a href="{{ route('catalog') }}">Katalog</a> /
        <a href="{{ route('catalog', ['kategori' => $product->category->slug]) }}">{{ $product->category->name }}</a>
    </div>

    <div class="detail">
        <div class="detail-img">
            @if($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
            @else
                <div class="ph ph-{{ $product->id % 4 }}"><x-icon :name="$product->category->icon" :size="88" /></div>
            @endif
        </div>

        <div>
            <span class="eyebrow">{{ $product->category->name }}</span>
            <h1 style="font-size:clamp(1.7rem,3.2vw,2.4rem)">{{ $product->name }}</h1>

            <div class="rating-line">
                @if($ratingCount > 0)
                    <x-stars :value="$ratingAvg" /> <b>{{ number_format($ratingAvg, 1) }}</b> <span>({{ $ratingCount }} ulasan)</span>
                @else
                    <span>Belum ada ulasan</span>
                @endif
                @if($sold > 0)<span>· Terjual {{ $sold }}</span>@endif
            </div>

            <p class="price-big">@if($hasVariants)<small class="muted" style="font-size:.8rem;font-weight:500" id="price-prefix">{{ $variants->pluck('price')->unique()->count() > 1 ? 'Mulai ' : '' }}</small>@endif<span id="price-now">@rp($product->price)</span> <span class="muted small" style="font-weight:500">/ {{ $product->unit }}</span></p>

            @if($product->wholesale_price && ! $hasVariants)
                <div class="wholesale">
                    <x-icon name="percent" :size="20" />
                    <span><b>Harga grosir @rp($product->wholesale_price)</b> / {{ $product->unit }}, minimal {{ $product->min_wholesale_qty }} {{ $product->unit }}</span>
                </div>
            @endif

            <a class="seller-box" href="{{ route('shop.show', $product->shop->slug) }}">
                <x-avatar :src="$product->shop->logo_url" :name="$product->shop->name" :size="44" />
                <div style="flex:1">
                    <b style="color:var(--ink)">{{ $product->shop->name }}</b>
                    <div class="small muted" style="display:flex;gap:.3rem;align-items:center"><x-icon name="pin" :size="13" /> {{ $product->shop->city }}</div>
                </div>
                <span class="badge approved"><x-icon name="shield" :size="13" /> Terverifikasi</span>
            </a>

            <p>{{ $product->description }}</p>

            @if($product->story)
                <div class="story"><small>Cerita di balik produk</small>{{ $product->story }}</div>
            @endif

            <ul class="meta-list">
                <li><span class="muted">Stok</span><b>{{ $inStock ? $product->stock.' '.$product->unit : 'Habis' }}</b></li>
                <li><span class="muted">Berat</span><b>{{ $product->weight_grams }} gr</b></li>
                <li><span class="muted">Asal</span><b>{{ $product->origin_city }}, Sumatera Utara</b></li>
            </ul>

            <div class="buy-box">
                @if($isBuyer)
                    @if($inStock)
                        <form method="POST" action="{{ route('cart.add', $product->id) }}" id="buy-form">
                            @csrf
                            @if($hasVariants)
                                <div class="small muted" style="margin-bottom:.2rem">Pilih varian</div>
                                <div class="var-opts" role="radiogroup">
                                    @foreach($variants as $var)
                                        <label>
                                            <input type="radio" name="variant_id" value="{{ $var->id }}" data-price="{{ $var->price }}" data-stock="{{ $var->stock }}" @disabled($var->stock < 1) required>
                                            <span>{{ $var->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            <div class="buy-row" style="margin-bottom:.8rem">
                                <div class="qty">
                                    <button type="button" data-step="-1" aria-label="Kurangi">−</button>
                                    <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" aria-label="Jumlah">
                                    <button type="button" data-step="1" aria-label="Tambah">+</button>
                                </div>
                                <span class="muted small" id="stock-label">Stok {{ $product->stock }} {{ $product->unit }}</span>
                            </div>
                            <div class="buy-row">
                                <button class="btn outline lg" type="submit" style="flex:1"><x-icon name="cart" :size="18" /> Tambah ke keranjang</button>
                                <button class="btn lg" type="submit" name="buy_now" value="1" style="flex:1">Beli sekarang</button>
                            </div>
                        </form>
                    @else
                        <button class="btn lg block" type="button" disabled>Stok habis</button>
                    @endif

                    <a class="btn outline block" style="margin-top:.8rem" href="{{ route('chat.open', ['kind' => 'store', 'toko' => $product->shop->slug]) }}"><x-icon name="message" :size="17" /> Chat toko</a>
                    <form method="POST" action="{{ route('wishlist.toggle', $product->id) }}" style="margin-top:.8rem">
                        @csrf
                        <button class="btn outline block" type="submit">
                            <x-icon name="heart" :size="17" />
                            {{ \App\Support\Shopper::wished($product->id) ? 'Hapus dari wishlist' : 'Simpan ke wishlist' }}
                        </button>
                    </form>
                @elseif(! $user)
                    <a class="btn lg block" href="{{ route('login', ['next' => $nextUrl]) }}"><x-icon name="cart" :size="18" /> Masuk untuk membeli</a>
                    <p class="muted small center" style="margin:.7rem 0 0">Belum punya akun? <a href="{{ route('register') }}" style="color:var(--primary);font-weight:600">Daftar gratis</a></p>
                @else
                    <p class="muted small" style="margin:0">Anda masuk dengan akun non-pembeli. Gunakan akun pembeli untuk berbelanja.</p>
                @endif
            </div>
        </div>
    </div>

    <section class="section" style="padding-bottom:1rem">
        <div class="section-head"><h2>Ulasan pembeli</h2></div>
        @if($reviews->isEmpty())
            <div class="empty">Belum ada ulasan untuk produk ini.</div>
        @else
            <div class="panel review-list">
                @foreach($reviews as $r)
                    <div class="review">
                        <x-avatar :src="$r->user->avatar_url" :name="$r->user->name" :size="40" />
                        <div>
                            <b style="color:var(--ink)">{{ $r->user->name }}</b>
                            <span class="muted small"> · {{ $r->created_at->diffForHumans() }}</span><br>
                            <x-stars :value="$r->rating" :size="14" />
                            @if($r->comment)<p>{{ $r->comment }}</p>@endif
                            <x-review-photos :review="$r" />
                            @if($r->reply)<div class="reply-box"><b>Balasan penjual</b>{{ $r->reply }}</div>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if($related->isNotEmpty())
        <section class="section">
            <div class="section-head"><h2>Produk serupa</h2></div>
            <div class="grid cols-4">
                @foreach($related as $p)<x-product-card :product="$p" />@endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.qty').forEach(function (box) {
        var input = box.querySelector('input');
        box.querySelectorAll('button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var v = parseInt(input.value || '1', 10) + parseInt(btn.dataset.step, 10);
                var max = parseInt(input.max || '999', 10);
                input.value = Math.max(1, Math.min(max, v));
            });
        });
    });

    // Varian: harga & stok mengikuti pilihan
    (function () {
        var radios = document.querySelectorAll('input[name=variant_id]');
        if (!radios.length) return;
        var qty = document.querySelector('#buy-form input[name=quantity]');
        radios.forEach(function (r) {
            r.addEventListener('change', function () {
                document.getElementById('price-now').textContent = 'Rp ' + Number(r.dataset.price).toLocaleString('id-ID');
                var pre = document.getElementById('price-prefix'); if (pre) pre.textContent = '';
                document.getElementById('stock-label').textContent = 'Stok ' + r.dataset.stock;
                qty.max = r.dataset.stock;
                if (parseInt(qty.value, 10) > parseInt(r.dataset.stock, 10)) qty.value = r.dataset.stock;
            });
        });
    })();
</script>
@endpush
