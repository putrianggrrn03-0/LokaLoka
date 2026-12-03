@extends('layouts.app')
@section('title', 'Katalog')

@section('content')
<div class="container page-pad">
    <x-back :href="route('home')" />

    <div style="display:flex;justify-content:space-between;align-items:end;gap:1rem;flex-wrap:wrap;margin-bottom:1rem">
        <div>
            <h1 class="page-title" style="margin-bottom:.2rem">
                @if($filters['q'] !== '')Hasil untuk “{{ $filters['q'] }}”@else Semua produk @endif
            </h1>
            <p class="muted" style="margin:0">{{ $products->total() }} produk ditemukan</p>
        </div>
    </div>

    <form method="GET" action="{{ route('catalog') }}" class="filterbar">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari produk…" aria-label="Cari produk">
        <select name="kategori" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $c)
                <option value="{{ $c->slug }}" @selected($filters['kategori'] === $c->slug)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="kota" aria-label="Kota">
            <option value="">Semua kota</option>
            @foreach($cities as $city)
                <option value="{{ $city }}" @selected($filters['kota'] === $city)>{{ $city }}</option>
            @endforeach
        </select>
        <select name="urut" aria-label="Urutkan">
            <option value="">Terbaru</option>
            <option value="termurah" @selected($filters['urut'] === 'termurah')>Harga terendah</option>
            <option value="termahal" @selected($filters['urut'] === 'termahal')>Harga tertinggi</option>
        </select>
        <button class="btn" type="submit"><x-icon name="search" :size="16" /> Terapkan</button>
        <label class="check" style="grid-column:1/-1;margin:0;font-weight:500">
            <input type="checkbox" name="grosir" value="1" @checked($filters['grosir'])> Hanya produk dengan harga grosir
        </label>
    </form>

    @if($products->isEmpty())
        <div class="empty">Tidak ada produk yang cocok dengan filter Anda. <a href="{{ route('catalog') }}" style="color:var(--primary);font-weight:600">Reset filter</a></div>
    @else
        <div class="grid cols-4">
            @foreach($products as $p)<x-product-card :product="$p" />@endforeach
        </div>
        {{ $products->links() }}
    @endif
</div>
@endsection
