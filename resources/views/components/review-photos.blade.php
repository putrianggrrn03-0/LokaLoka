@props(['review'])
@if(! empty($review->photo_urls))
    <div class="review-photos">
        @foreach($review->photo_urls as $url)
            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Foto ulasan" loading="lazy"></a>
        @endforeach
    </div>
@endif
