@props(['product'])
@php
    $rating = (float) ($product->reviews_avg_rating ?? 0);
    $user = auth()->user();
@endphp
<div class="pcard">
    <a class="pcard-link" href="{{ route('product.show', $product->slug) }}">
        <div class="pcard-img">
            @if($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
            @else
                <div class="ph ph-{{ $product->id % 4 }}">
                    @if($product->relationLoaded('category') && $product->category)
                        <x-icon :name="$product->category->icon" :size="44" />
                    @else
                        <span>{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                    @endif
                </div>
            @endif
            @if($product->wholesale_price)<span class="tag">Grosir</span>@endif
            @if($product->stock < 1)<span class="tag soldout">Habis</span>@endif
        </div>
        <div class="pcard-body">
            <h3>{{ $product->name }}</h3>
            <p class="price">@rp($product->price)</p>
            @if($rating > 0)
                <p class="pcard-rate"><x-icon name="star" :size="13" /> {{ number_format($rating, 1) }}</p>
            @endif
            <p class="pcard-shop"><x-icon name="pin" :size="13" /> {{ $product->origin_city }} · {{ $product->shop->name }}</p>
        </div>
    </a>

    @if(! $user)
        <a class="wish" href="{{ route('login', ['next' => '/produk/'.$product->slug]) }}" aria-label="Simpan ke wishlist"><x-icon name="heart" :size="17" /></a>
    @elseif($user->isBuyer())
        <form class="wish-form" method="POST" action="{{ route('wishlist.toggle', $product->id) }}">
            @csrf
            <button class="wish {{ \App\Support\Shopper::wished($product->id) ? 'on' : '' }}" type="submit" aria-label="Wishlist"><x-icon name="heart" :size="17" /></button>
        </form>
    @endif
</div>
