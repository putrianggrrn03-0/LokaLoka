@props(['value' => 0, 'size' => 15])
<span class="stars" role="img" aria-label="Rating {{ number_format((float) $value, 1) }} dari 5">@for($i = 1; $i <= 5; $i++)<span class="star {{ $i <= round((float) $value) ? 'on' : '' }}"><x-icon name="star" :size="$size" /></span>@endfor</span>
