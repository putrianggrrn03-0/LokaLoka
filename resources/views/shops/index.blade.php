@extends('layouts.app')
@section('title', 'Semua Toko')
@section('description', 'Jelajahi toko UMKM dan pengrajin lokal terverifikasi di Lokaloka.')

@section('content')
<div class="container" style="padding:1.5rem 0 3rem">
    <x-back :href="route('home')" label="Beranda" />
    <h1>Semua toko</h1>

    <form class="filter-row" method="GET" action="{{ route('shops.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari toko…" aria-label="Cari toko">
        <select name="provinsi" aria-label="Provinsi"><option value="">Semua provinsi</option>@foreach($provinces as $pv)<option value="{{ $pv }}" @selected($province === $pv)>{{ $pv }}</option>@endforeach</select>
        <select name="kota" aria-label="Kota"><option value="">Semua kota</option>@foreach($cities as $c)<option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>@endforeach</select>
        <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
    </form>

    @if($shops->isEmpty())
        <div class="empty">Tidak ada toko yang cocok.</div>
    @else
        <div class="grid cols-3">
            @foreach($shops as $s)
                <a class="panel" href="{{ route('shop.show', $s->slug) }}" style="display:flex;gap:1rem;align-items:center;color:inherit;text-decoration:none">
                    <x-avatar :src="$s->logo_url" :name="$s->name" :size="56" />
                    <div>
                        <b style="color:var(--ink)">{{ $s->name }}</b><br>
                        <span class="muted small"><x-icon name="pin" :size="13" /> {{ $s->city }}, {{ $s->partner->province }}</span><br>
                        <span class="muted small">{{ $s->products_count }} produk</span>
                    </div>
                </a>
            @endforeach
        </div>
        {{ $shops->links() }}
    @endif
</div>
@endsection
