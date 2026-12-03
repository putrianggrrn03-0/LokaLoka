@php $isAdmin = auth()->user()->isAdmin(); $meId = auth()->id(); @endphp
@if($isAdmin)
    <form class="filter-row" method="GET" action="{{ route('chat.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau kode pesanan…" aria-label="Cari">
        <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
    </form>
@endif
@if($convs->isEmpty())
    <div class="empty">Belum ada percakapan.@if(! $isAdmin) Mulai dari halaman pesanan atau halaman toko.@endif</div>
@else
    <div class="panel conv-list" style="padding:0;overflow:hidden">
        @foreach($convs as $c)
            @php $who = $isAdmin ? $c->buyer->display_name.' ↔ '.$c->other->display_name : ($c->buyer_id === $meId ? $c->other->display_name : $c->buyer->display_name); @endphp
            <a href="{{ route('chat.show', $c->id) }}">
                <x-avatar :src="($c->buyer_id === $meId ? $c->other : $c->buyer)->avatar_url" :name="$who" :size="40" />
                <span style="min-width:0">
                    <b style="color:var(--ink);display:block">{{ $who }}</b>
                    <span class="muted small">{{ \App\Models\Conversation::KINDS[$c->kind] ?? $c->kind }} · {{ $c->subject }}</span>
                </span>
                <span class="muted small" style="margin-left:auto;white-space:nowrap">{{ $c->last_message_at?->diffForHumans() }}</span>
                @if(($unread[$c->id] ?? 0) > 0)<span class="unread">{{ $unread[$c->id] }}</span>@endif
            </a>
        @endforeach
    </div>
    {{ $convs->links() }}
@endif
