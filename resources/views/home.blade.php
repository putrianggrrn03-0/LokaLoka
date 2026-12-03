@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
<div class="container">
    <div class="banner-grid">
        @php
            $heroBanners = $banners['hero'] ?? collect();
            $sideBanners = $banners['side'] ?? collect();
            $slides = [
                ['img' => 'kopi', 'tag' => 'Kopi Sumatera Utara', 'title' => 'Belanja produk lokal, <em>kenali ceritanya.</em>', 'text' => 'Kopi, tenun, sambal, anyaman, dan banyak lagi dari UMKM dan pengrajin Sumatera Utara.'],
                ['img' => 'tenun', 'tag' => 'Kriya & tekstil', 'title' => 'Tenun & batik <em>buatan tangan.</em>', 'text' => 'Setiap motif membawa cerita pengrajin yang menenunnya.'],
                ['img' => 'sambal', 'tag' => 'Makanan & oleh-oleh', 'title' => 'Pedasnya <em>asli rumahan.</em>', 'text' => 'Sambal, camilan, dan oleh-oleh khas langsung dari dapur UMKM.'],
                ['img' => 'anyaman', 'tag' => 'Harga grosir', 'title' => 'Lebih hemat untuk <em>jumlah besar.</em>', 'text' => 'Beli grosir langsung dari produsen untuk usaha atau hadiah.'],
            ];
            $slideCount = $heroBanners->isNotEmpty() ? $heroBanners->count() : count($slides);
        @endphp
        <div class="banner-slider" id="hero-slider" aria-roledescription="carousel" aria-label="Promosi">
            @if($heroBanners->isNotEmpty())
                @foreach($heroBanners as $i => $hb)
                    @php $hl = \App\Models\Banner::safeLink($hb->link_url) ? route('banner.go', $hb->id) : null; @endphp
                    @if($hl)<a href="{{ $hl }}" rel="nofollow noopener" class="banner-slide bs-photo {{ $i === 0 ? 'on' : '' }}">@else<div class="banner-slide bs-photo {{ $i === 0 ? 'on' : '' }}">@endif
                        <img class="bs-full" src="{{ $hb->image_url }}" alt="{{ $hb->title }}" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                        @if($hb->title || $hb->subtitle || $hb->cta_label || $hb->badge)
                            <span class="bn-shade"></span>
                            <span class="bs-text">
                                @if($hb->badge)<span class="bs-tag">{{ $hb->badge }}</span>@endif
                                @if($hb->title)<h2 class="bs-h">{{ $hb->title }}</h2>@endif
                                @if($hb->subtitle)<p>{{ $hb->subtitle }}</p>@endif
                                @if($hb->cta_label)<span class="btn light lg">{{ $hb->cta_label }} <x-icon name="arrow" :size="16" /></span>@endif
                            </span>
                        @endif
                    @if($hl)</a>@else</div>@endif
                @endforeach
            @else
                @foreach($slides as $i => $sl)
                    <div class="banner-slide {{ $i === 0 ? 'on' : '' }}" data-bg="{{ $sl['img'] }}">
                        <div class="bs-text">
                            <span class="bs-tag">{{ $sl['tag'] }}</span>
                            @if($i === 0)<h1>{!! $sl['title'] !!}</h1>@else<h2 class="bs-h">{!! $sl['title'] !!}</h2>@endif
                            <p>{{ $sl['text'] }}</p>
                            <a href="{{ route('catalog') }}" class="btn light lg">Mulai belanja <x-icon name="arrow" :size="16" /></a>
                        </div>
                        <img class="bs-img" src="{{ asset('img/banner/'.$sl['img'].'.svg') }}" alt="" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                    </div>
                @endforeach
            @endif
            @if($slideCount > 1)
                <button type="button" class="bs-nav prev" aria-label="Sebelumnya">‹</button>
                <button type="button" class="bs-nav next" aria-label="Berikutnya">›</button>
                <div class="bs-dots">@for($i = 0; $i < $slideCount; $i++)<button type="button" class="{{ $i === 0 ? 'on' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>@endfor</div>
            @endif
        </div>
        <div class="promo-stack">
            @for($slot = 0; $slot < 2; $slot++)
                @php $slotItems = $sideBanners->values()->filter(fn ($x, $k) => $k % 2 === $slot)->values(); @endphp
                @if($slotItems->isNotEmpty())
                    <div class="fader fader-side" data-offset="{{ $slot * 1500 }}">
                        @foreach($slotItems as $k => $sb)
                            @include('home._banner', ['b' => $sb, 'cls' => 'bn-side'.($k === 0 ? ' on' : '')])
                        @endforeach
                    </div>
                @else
                    @php $c = $categories->values()->get($slot); @endphp
                    @if($c)
                        <a class="promo {{ $slot === 0 ? 'a' : 'b' }}" style="background-image:url('{{ asset('img/banner/promo-'.($slot === 0 ? 'a' : 'b').'.svg') }}')" href="{{ route('catalog', ['kategori' => $c->slug]) }}">
                            <x-icon :name="$c->icon" :size="44" />
                            <b>{{ $c->name }}</b>
                            <span>{{ $c->description }}</span>
                        </a>
                    @endif
                @endif
            @endfor
        </div>
    </div>
</div>

@if($vouchers->isNotEmpty())
<section class="section tight" style="padding-bottom:0">
    <div class="container">
        <div class="section-head"><h2>Kupon untuk Anda</h2><a href="{{ route('promo') }}" class="link-more">Lihat semua kupon <x-icon name="arrow" :size="16" /></a></div>
        <div class="ticket-grid">
            @foreach($vouchers as $c)@include('coupons._ticket', ['c' => $c, 'mode' => 'copy'])@endforeach
        </div>
    </div>
</section>
@endif

<section class="section tight">
    <div class="container">
        <div class="section-head"><h2>Kategori</h2></div>
        <div class="grid cols-7">
            @foreach($categories as $c)
                <a class="cat-tile" href="{{ route('catalog', ['kategori' => $c->slug]) }}">
                    <span class="ico"><x-icon :name="$c->icon" :size="22" /></span>
                    {{ $c->name }}
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="section tight" style="padding-top:0">
    <div class="container">
        <div class="section-head"><h2>Promo pilihan</h2><a href="{{ route('promo') }}" class="link-more">Semua promo <x-icon name="arrow" :size="16" /></a></div>
        <div class="tile-row">
            @php $tileBanners = $banners['tiles'] ?? collect(); @endphp
            @if($tileBanners->isNotEmpty())
                @foreach($tileBanners as $tb)@include('home._banner', ['b' => $tb, 'cls' => 'bn-tile'])@endforeach
            @else
                @foreach([
                    ['tile-fashion', 'Fashion & Tekstil', 'Tenun, batik & aksesori', 'Diskon hingga 30%'],
                    ['tile-beauty', 'Kecantikan & Herbal', 'Perawatan alami pilihan', 'Baru'],
                    ['tile-food', 'Makanan & Oleh-oleh', 'Rasa asli daerah', 'Terlaris'],
                    ['tile-drink', 'Minuman', 'Kopi, teh & jamu', 'Segar'],
                ] as [$img, $name, $sub, $badge])
                    @php $cat = $categories->firstWhere('name', $name); @endphp
                    @include('home._tile', ['img' => asset('img/banner/'.$img.'.svg'), 'cls' => 'bn-tile', 'href' => $cat ? route('catalog', ['kategori' => $cat->slug]) : route('catalog'), 'title' => $name, 'subtitle' => $sub, 'badge' => $badge])
                @endforeach
            @endif
        </div>
    </div>
</section>

<section class="section" style="padding-top:1.5rem">
    <div class="container">
        <div class="section-head">
            <h2>Produk terbaru</h2>
            <a href="{{ route('catalog') }}" class="link-more">Lihat semua <x-icon name="arrow" :size="16" /></a>
        </div>
        @if($latest->isEmpty())
            <div class="empty">Belum ada produk yang tersedia.</div>
        @else
            <div class="grid cols-4">
                @foreach($latest as $p)<x-product-card :product="$p" />@endforeach
            </div>
        @endif
    </div>
</section>

<section class="section tight" style="padding:0 0 1.5rem">
    <div class="container">
        @php $stripBanners = $banners['strip'] ?? collect(); @endphp
        @if($stripBanners->isNotEmpty())
            <div class="fader fader-strip" data-offset="0">@foreach($stripBanners as $k => $sbn)@include('home._banner', ['b' => $sbn, 'cls' => 'bn-strip'.($k === 0 ? ' on' : '')])@endforeach</div>
        @else
            @include('home._tile', ['img' => asset('img/banner/strip-promo.svg'), 'cls' => 'bn-strip', 'href' => route('promo'), 'badge' => 'PROMO', 'title' => 'Gratis ongkir untuk belanja pertama', 'subtitle' => 'Pakai kupon di checkout dan nikmati produk UMKM lokal.', 'cta' => 'Lihat kupon'])
        @endif
    </div>
</section>

@if($shops->isNotEmpty())
<section class="section white">
    <div class="container">
        <div class="section-head"><h2>Toko pilihan</h2></div>
        <div class="grid cols-4">
            @foreach($shops as $s)
                <a class="panel shop-card" href="{{ route('shop.show', $s->slug) }}">
                    <div style="margin-bottom:1rem"><x-avatar :src="$s->logo_url" :name="$s->name" :size="52" /></div>
                    <h3 style="margin-bottom:.2rem">{{ $s->name }}</h3>
                    <p class="muted small" style="display:flex;gap:.3rem;align-items:center"><x-icon name="pin" :size="13" /> {{ $s->city }} · {{ $s->products_count }} produk</p>
                    <p class="small" style="margin:0">{{ $s->tagline }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($picks->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-head"><h2>Mungkin Anda suka</h2></div>
        <div class="grid cols-4">
            @foreach($picks as $p)<x-product-card :product="$p" />@endforeach
        </div>
    </div>
</section>
@endif

<section class="section tight" style="padding:0 0 1.5rem">
    <div class="container">
        @php $bottomBanners = $banners['bottom'] ?? collect(); @endphp
        @if($bottomBanners->isNotEmpty())
            <div class="fader fader-bottom" data-offset="1000">@foreach($bottomBanners as $k => $bbn)@include('home._banner', ['b' => $bbn, 'cls' => 'bn-bottom'.($k === 0 ? ' on' : '')])@endforeach</div>
        @else
            @include('home._tile', ['img' => asset('img/banner/bottom-promo.svg'), 'cls' => 'bn-bottom', 'href' => route('shops.index'), 'badge' => 'DUKUNG UMKM', 'title' => 'Setiap pembelian membantu pengrajin lokal bertumbuh', 'subtitle' => 'Jelajahi toko-toko pilihan dari Sumatera Utara.', 'cta' => 'Jelajahi toko'])
        @endif
    </div>
</section>

@if($platformReviews->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="main-head">
            <div><span class="eyebrow">Kata mereka</span><h2 style="margin:0">Kata mereka tentang Lokaloka</h2>
            <span class="muted small">{{ number_format($platformAvg, 1, ',', '') }} dari 5 · {{ $platformCount }} ulasan</span></div>
            <a class="btn outline sm" href="{{ route('platform.reviews') }}">Lihat semua ulasan</a>
        </div>
        <div class="pr-home">
            @foreach($platformReviews as $r)
                <article class="panel pr-item">
                    <header>
                        <x-avatar :src="$r->user->avatar_url" :name="$r->user->name" :size="38" />
                        <div><b>{{ $r->user->name }}</b><div class="muted small">{{ $r->role_label }}</div></div>
                        <span style="margin-left:auto"><x-stars :value="$r->rating" /></span>
                    </header>
                    <p>{{ \Illuminate\Support\Str::limit($r->comment, 160) }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="trust" style="border-top:1px solid var(--line)">
    <div class="container trust-grid">
        <div class="trust-item"><span class="ico"><x-icon name="shield" :size="20" /></span><div><b>Penjual terverifikasi</b><span>Setiap toko ditinjau tim Lokaloka</span></div></div>
        <div class="trust-item"><span class="ico"><x-icon name="book" :size="20" /></span><div><b>Cerita di tiap produk</b><span>Kenali pembuat dan prosesnya</span></div></div>
        <div class="trust-item"><span class="ico"><x-icon name="percent" :size="20" /></span><div><b>Harga grosir</b><span>Lebih hemat untuk jumlah besar</span></div></div>
        <div class="trust-item"><span class="ico"><x-icon name="star" :size="20" /></span><div><b>Ulasan pembeli</b><span>Dari pembeli yang sudah menerima pesanan</span></div></div>
    </div>
</section>
@push('scripts')
@once
<script>
(function () {
    // Banner samping / lebar tengah / lebar bawah: ganti foto otomatis tiap 3 detik (tanpa tombol).
    document.querySelectorAll('.fader').forEach(function (box) {
        var items = box.children;
        if (items.length < 2) return;
        var i = 0;
        setTimeout(function () {
            setInterval(function () {
                items[i].classList.remove('on');
                i = (i + 1) % items.length;
                items[i].classList.add('on');
            }, 3000);
        }, parseInt(box.getAttribute('data-offset') || '0', 10));
    });
})();
(function () {
    var box = document.getElementById('hero-slider');
    if (!box) return;
    var slides = box.querySelectorAll('.banner-slide'), dots = box.querySelectorAll('.bs-dots button');
    var cur = 0, timer = null, DELAY = 3000;
    function go(n) {
        cur = (n + slides.length) % slides.length;
        slides.forEach(function (s, i) { s.classList.toggle('on', i === cur); });
        dots.forEach(function (d, i) { d.classList.toggle('on', i === cur); });
    }
    function start() { stop(); timer = setInterval(function () { go(cur + 1); }, DELAY); }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    var pv = box.querySelector('.prev'), nx = box.querySelector('.next');
    if (pv) pv.addEventListener('click', function (e) { e.preventDefault(); go(cur - 1); start(); });
    if (nx) nx.addEventListener('click', function (e) { e.preventDefault(); go(cur + 1); start(); });
    if (slides.length < 2) return;
    dots.forEach(function (d, i) { d.addEventListener('click', function (e) { e.preventDefault(); go(i); start(); }); });
    box.addEventListener('mouseenter', stop);
    box.addEventListener('mouseleave', start);
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
    start();
})();
</script>
@endonce
@endpush
@endsection
