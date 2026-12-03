@extends('layouts.account')
@section('title', 'Akun Saya')

@section('account')
@php $me = auth()->user(); @endphp
<h1 class="page-title">Halo, {{ \Illuminate\Support\Str::before($me->name, ' ') }}</h1>

@if($score['percent'] < 100)<x-profile-score :score="$score" />@endif

<section class="panel" style="margin-bottom:1.2rem">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
        <h3 style="margin:0">Status pesanan</h3>
        <a class="link-more" href="{{ route('orders.index') }}">Lihat semua <x-icon name="arrow" :size="15" /></a>
    </div>
    <div class="status-tiles">
        @foreach([
            ['pending_payment', 'Belum bayar', 'wallet'],
            ['processing', 'Diproses', 'package'],
            ['shipped', 'Dikirim', 'truck'],
            ['completed', 'Selesai', 'check'],
        ] as [$key, $label, $icon])
            <a class="status-tile" href="{{ route('orders.index', ['status' => $key]) }}">
                <x-icon :name="$icon" :size="24" /> {{ $label }}
                @if(($counts[$key] ?? 0) > 0)<span class="n">{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>
</section>

<div class="grid cols-3" style="margin-bottom:1.2rem">
    <a class="panel stat" href="{{ route('wishlist.index') }}" style="text-decoration:none"><span class="ico"><x-icon name="heart" :size="22" /></span><div><b>{{ $wishCount }}</b><span>Produk di wishlist</span></div></a>
    <a class="panel stat" href="{{ route('addresses.index') }}" style="text-decoration:none"><span class="ico"><x-icon name="pin" :size="22" /></span><div><b>{{ $addressCount }}</b><span>Alamat tersimpan</span></div></a>
    <a class="panel stat" href="{{ route('account.reviews') }}" style="text-decoration:none"><span class="ico"><x-icon name="star" :size="22" /></span><div><b>{{ $me->reviews()->count() }}</b><span>Ulasan ditulis</span></div></a>
</div>

<section>
    <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Pesanan terbaru</h3></div>
    @if($recent->isEmpty())
        <div class="empty">Belum ada pesanan. <a href="{{ route('catalog') }}" style="color:var(--primary);font-weight:600">Mulai belanja</a></div>
    @else
        @foreach($recent as $o)
            <section class="panel order-card">
                <div class="order-head">
                    <span><b style="color:var(--ink)">{{ $o->shop->name }}</b> · <span class="muted">{{ $o->code }}</span></span>
                    <span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span>
                </div>
                <div class="order-foot">
                    <span class="muted small">{{ $o->items->count() }} produk · Total <b style="color:var(--ink)">@rp($o->total)</b></span>
                    <a class="btn outline sm" href="{{ route('orders.show', $o->code) }}">Lihat detail</a>
                </div>
            </section>
        @endforeach
    @endif
</section>
@endsection
