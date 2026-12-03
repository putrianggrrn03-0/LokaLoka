@extends('layouts.app')
@section('title', $shop->name)

@section('content')
<section class="shop-banner" @if($shop->banner_url) style="background:linear-gradient(rgba(11,31,58,.65),rgba(11,31,58,.75)),url('{{ $shop->banner_url }}') center/cover" @endif>
    <div class="container">
        <x-back :href="route('catalog')" />
        <div style="display:flex;gap:1.4rem;align-items:center;flex-wrap:wrap">
            <x-avatar :src="$shop->logo_url" :name="$shop->name" :size="72" />
            <div style="flex:1;min-width:240px">
                <h1>{{ $shop->name }}</h1>
                @if($shop->tagline)<p>{{ $shop->tagline }}</p>@endif
                @if($shop->opening_hours || $shop->whatsapp || $shop->instagram)
                    <div class="shop-contact">
                        @if($shop->opening_hours)<span><x-icon name="clock" :size="14" /> {{ $shop->opening_hours }}</span>@endif
                        @if($shop->whatsapp)<span><x-icon name="message" :size="14" /> WhatsApp {{ $shop->whatsapp }}</span>@endif
                        @if($shop->instagram)<span><x-icon name="external" :size="14" /> &#64;{{ $shop->instagram }}</span>@endif
                    </div>
                @endif
                @auth @if(auth()->user()->isBuyer())<a class="btn outline sm" style="margin-bottom:.6rem" href="{{ route('chat.open', ['kind' => 'store', 'toko' => $shop->slug]) }}"><x-icon name="message" :size="15" /> Chat toko</a>@endif @endauth
                <div class="shop-meta">
                    <span><x-icon name="pin" :size="15" /> {{ $shop->city }}, {{ $shop->partner->province }}</span>
                    <span><x-icon name="package" :size="15" /> {{ $products->total() }} produk</span>
                    @if($ratingCount > 0)<span><x-icon name="star" :size="15" /> {{ number_format($ratingAvg, 1) }} ({{ $ratingCount }} ulasan)</span>@endif
                    <span><x-icon name="shield" :size="15" /> Penjual terverifikasi</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    @if($shop->description)
        <p style="max-width:48em;margin:2rem 0 0">{{ $shop->description }}</p>
    @endif

    <div style="margin:2rem 0 3rem">
        @if($products->isEmpty())
            <div class="empty">Toko ini belum memiliki produk aktif.</div>
        @else
            <div class="grid cols-4">
                @foreach($products as $p)<x-product-card :product="$p" />@endforeach
            </div>
            {{ $products->links() }}
        @endif
    </div>
</div>
@endsection
