@php
    $u = auth()->user();
    $isBuyer = $u && $u->isBuyer();
    $cats = \App\Support\Shopper::categories();
    $activeCat = request('kategori');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lokaloka') · Every Local Product Has a Story</title>
    <meta name="description" content="@yield('description', 'Belanja produk UMKM dan pengrajin lokal pilihan dari Sumatera Utara di Lokaloka.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="Lokaloka">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Lokaloka')">
    <meta property="og:description" content="@yield('description', 'Belanja produk UMKM dan pengrajin lokal pilihan di Lokaloka.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v=6">
</head>
<body class="store">
<div class="topbar">
    <div class="container">
        <span>Produk UMKM lokal pilihan dari Sumatera Utara</span>
        @guest
            <a href="{{ route('partner.register') }}" class="hide-m">Mulai Berjualan →</a>
        @endguest
    </div>
</div>

<header class="store-header">
    <div class="container sh-row">
        <a class="brand" href="{{ route('home') }}">
            <span class="logo-mark"><x-icon name="pin" :size="18" /></span>
            <span>Loka<b>loka</b></span>
        </a>

        <form class="sh-search" method="GET" action="{{ route('catalog') }}" role="search">
            <select name="kategori" aria-label="Kategori">
                <option value="">Semua</option>
                @foreach($cats as $c)
                    <option value="{{ $c->slug }}" @selected($activeCat === $c->slug)>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk lokal…" aria-label="Cari produk">
            <button type="submit" aria-label="Cari"><x-icon name="search" :size="18" /></button>
        </form>

        <div class="sh-actions">
            @guest
                <a href="{{ route('login') }}" class="btn outline sm">Masuk</a>
                <a href="{{ route('register') }}" class="btn sm">Daftar</a>
            @else
                <a class="icon-btn" href="{{ route('chat.index') }}" aria-label="Chat" title="Chat">
                    <x-icon name="message" :size="22" />
                    @if(($chatUnread = \App\Services\ChatService::unread(auth()->user())) > 0)<span class="count">{{ $chatUnread }}</span>@endif
                </a>
                <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifikasi" title="Notifikasi">
                    <x-icon name="bell" :size="22" />
                    @if(\App\Services\Notifier::unreadCount() > 0)<span class="count">{{ \App\Services\Notifier::unreadCount() }}</span>@endif
                </a>
                @if($isBuyer)
                    <a class="icon-btn" href="{{ route('wishlist.index') }}" aria-label="Wishlist" title="Wishlist"><x-icon name="heart" :size="22" /></a>
                    <a class="icon-btn" href="{{ route('cart.index') }}" aria-label="Keranjang" title="Keranjang">
                        <x-icon name="cart" :size="22" />
                        @if(\App\Support\Shopper::cartCount() > 0)<span class="count">{{ \App\Support\Shopper::cartCount() }}</span>@endif
                    </a>
                    <details class="menu">
                        <summary>
                            <x-avatar :src="$u->avatar_url" :name="$u->name" :size="32" />
                            <span class="menu-name">{{ \Illuminate\Support\Str::limit($u->name, 14) }}</span>
                            <x-icon name="chevron" :size="16" />
                        </summary>
                        <div class="menu-pop">
                            <div class="who">Masuk sebagai<br><b style="color:var(--ink)">{{ $u->email }}</b></div>
                            <a href="{{ route('account.index') }}"><x-icon name="user" :size="17" /> Akun saya</a>
                            <a href="{{ route('orders.index') }}"><x-icon name="receipt" :size="17" /> Pesanan saya</a>
                            <a href="{{ route('wishlist.index') }}"><x-icon name="heart" :size="17" /> Wishlist</a>
                            <a href="{{ route('addresses.index') }}"><x-icon name="pin" :size="17" /> Alamat</a>
                            <a href="{{ route('security.show') }}"><x-icon name="shield" :size="17" /> Keamanan akun</a>
                            <hr>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit"><x-icon name="logout" :size="17" /> Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route($u->homeRoute()) }}" class="btn outline sm"><x-icon name="grid" :size="15" /> Ke Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="btn dark sm" type="submit"><x-icon name="logout" :size="15" /> Keluar</button>
                    </form>
                @endif
            @endguest
        </div>
    </div>
    <nav class="cat-nav" aria-label="Kategori">
        <div class="container">
            <a href="{{ route('catalog') }}" class="{{ request()->routeIs('catalog') && ! $activeCat ? 'active' : '' }}">Semua produk</a>
            @foreach($cats as $c)
                <a href="{{ route('catalog', ['kategori' => $c->slug]) }}" class="{{ $activeCat === $c->slug ? 'active' : '' }}"><x-icon :name="$c->icon" :size="15" /> {{ $c->name }}</a>
            @endforeach
        </div>
    </nav>
</header>

<main>
    <div class="container">
        <x-security-banner />
        @foreach (['success', 'warning', 'error'] as $type)
            @if (session($type))<div class="flash {{ $type }}">{{ session($type) }}</div>@endif
        @endforeach
        @if ($errors->any())
            <div class="flash error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
    </div>
    @php $__body = $__env->yieldContent('content'); @endphp
    @if(! request()->routeIs('home') && ! str_contains($__body, 'class="back"'))
        <div class="container" style="padding-top:1.1rem"><x-back :href="route('home')" label="Kembali" /></div>
    @endif
    {!! $__body !!}
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="{{ route('home') }}">
                    <span class="logo-mark"><x-icon name="pin" :size="18" /></span><span>Loka<b>loka</b></span>
                </a>
                <p class="small" style="margin-top:1rem;max-width:26em">Every Local Product Has a Story. Belanja produk UMKM dan pengrajin lokal, kenali siapa yang membuatnya.</p>
            </div>
            <div>
                <h4>Belanja</h4>
                <ul>
                    <li><a href="{{ route('catalog') }}">Semua produk</a></li>
                    <li><a href="{{ route('catalog', ['grosir' => 1]) }}">Harga grosir</a></li>
                    <li><a href="{{ route('promo') }}">Kupon &amp; promo</a></li>
                    @foreach($cats->take(3) as $c)<li><a href="{{ route('catalog', ['kategori' => $c->slug]) }}">{{ $c->name }}</a></li>@endforeach
                </ul>
            </div>
            <div>
                <h4>Akun</h4>
                <ul>
                    @if($isBuyer)
                        <li><a href="{{ route('account.index') }}">Akun saya</a></li>
                        <li><a href="{{ route('orders.index') }}">Pesanan saya</a></li>
                        <li><a href="{{ route('wishlist.index') }}">Wishlist</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Masuk</a></li>
                        <li><a href="{{ route('register') }}">Daftar</a></li>
                    @endif
                </ul>
            </div>
            <div>
                <h4>Lokaloka</h4>
                <ul>
                    <li><a href="{{ route('about') }}">Tentang kami</a></li>
                    <li><a href="{{ route('shops.index') }}">Semua toko</a></li>
                    <li><a href="{{ route('platform.reviews') }}">Ulasan Lokaloka</a></li>
                    <li><a href="{{ route('logistics.directory') }}">Mitra logistik</a></li>
                    <li><a href="{{ route('legal.terms') }}">Syarat &amp; ketentuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}">Kebijakan privasi</a></li>
                    @guest<li><a href="{{ route('partner.register') }}">Mulai berjualan</a></li>@endguest
                </ul>
            </div>
        </div>
        <div class="copy">© {{ date('Y') }} Lokaloka. Dikembangkan awal untuk Sumatera Utara, dirancang untuk seluruh Indonesia.</div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
