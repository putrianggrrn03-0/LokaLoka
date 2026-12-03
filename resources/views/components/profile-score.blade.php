@props(['score', 'title' => 'Kelengkapan profil'])
@if(($score['percent'] ?? 0) < 100)
<section class="panel pscore">
    <div class="pscore-head">
        <div><b>{{ $title }}</b><div class="muted small">{{ $score['done'] }} dari {{ $score['total'] }} langkah selesai</div></div>
        <span class="pscore-pct">{{ $score['percent'] }}%</span>
    </div>
    <div class="pscore-bar"><i style="width:{{ $score['percent'] }}%"></i></div>
    @if($score['todo'])
        <div class="pscore-todo">
            @foreach($score['todo'] as $t)
                @if($t['href'])<a href="{{ $t['href'] }}">+ {{ $t['label'] }}</a>@else<span>+ {{ $t['label'] }}</span>@endif
            @endforeach
        </div>
    @endif
</section>
@endif
