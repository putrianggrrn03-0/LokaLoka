@props(['src' => null, 'name' => '?', 'size' => 36])
@if($src)
    <img class="av" src="{{ $src }}" alt="" style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span class="av av-ph" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ (int) round($size * 0.42) }}px">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
@endif
