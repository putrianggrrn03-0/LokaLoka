{{-- Kartu iklan serbaguna. Butuh: $img, $cls. Opsional: $href, $title, $subtitle, $badge, $cta, $alt --}}
@php $href = $href ?? null; @endphp
@if($href)<a href="{{ $href }}" class="bn {{ $cls }}" @if(! empty($nofollow)) rel="nofollow noopener" @endif>@else<div class="bn {{ $cls }}">@endif
    <img src="{{ $img }}" alt="{{ $alt ?? ($title ?? '') }}" loading="lazy">
    @if(! empty($title) || ! empty($subtitle) || ! empty($badge) || ! empty($cta))
        <span class="bn-shade"></span>
        <span class="bn-text">
            @if(! empty($badge))<em class="bn-badge">{{ $badge }}</em>@endif
            @if(! empty($title))<b>{{ $title }}</b>@endif
            @if(! empty($subtitle))<small>{{ $subtitle }}</small>@endif
            @if(! empty($cta))<u>{{ $cta }} →</u>@endif
        </span>
    @endif
@if($href)</a>@else</div>@endif
