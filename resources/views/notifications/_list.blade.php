<div class="main-head">
    <div><span class="eyebrow">Akun</span><h1>Notifikasi</h1><span class="muted small">{{ $unread }} belum dibaca</span></div>
    @if($unread)
        <form method="POST" action="{{ route('notifications.readall') }}">@csrf
            <button class="btn outline sm" type="submit"><x-icon name="check" :size="15" /> Tandai semua dibaca</button>
        </form>
    @endif
</div>

@if($items->isEmpty())
    <div class="empty">Belum ada notifikasi.</div>
@else
    <div class="panel" style="padding:.4rem 1.2rem">
        @foreach($items as $n)
            <a class="notif {{ $n->read_at ? '' : 'unread' }}" href="{{ route('notifications.open', $n->id) }}">
                <span class="dot"></span>
                <div>
                    <b>{{ $n->title }}</b>
                    @if($n->body)<span>{{ $n->body }}</span>@endif
                    <small>{{ $n->created_at->diffForHumans() }}</small>
                </div>
            </a>
        @endforeach
    </div>
    {{ $items->links() }}
@endif
