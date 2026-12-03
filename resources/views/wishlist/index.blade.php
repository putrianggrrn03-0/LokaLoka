@extends('layouts.account')
@section('title', 'Wishlist')

@section('account')
<h1 class="page-title">Wishlist</h1>

@if($products->isEmpty())
    <div class="empty">
        <x-icon name="heart" :size="40" />
        <p style="margin:.8rem 0 1.2rem">Belum ada produk favorit. Tekan ikon hati pada produk untuk menyimpannya.</p>
        <a class="btn" href="{{ route('catalog') }}">Jelajahi produk</a>
    </div>
@else
    <div class="grid cols-3">
        @foreach($products as $p)<x-product-card :product="$p" />@endforeach
    </div>
    {{ $products->links() }}
@endif
@endsection
