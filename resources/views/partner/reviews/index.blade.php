@extends('layouts.panel')
@section('title', 'Ulasan Pembeli')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Penjualan</span><h1>Ulasan pembeli</h1></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(2,1fr);max-width:520px">
    <div class="panel stat"><span class="ico"><x-icon name="star" :size="22" /></span><div><b>{{ $total ? number_format($avg, 1) : '-' }}</b><span>Rating rata-rata</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="message" :size="22" /></span><div><b>{{ $total }}</b><span>Total ulasan</span></div></div>
</div>

@if($reviews->isEmpty())
    <div class="empty">Belum ada ulasan. Ulasan muncul setelah pembeli menyelesaikan pesanan.</div>
@else
    <div class="panel review-list">
        @foreach($reviews as $r)
            <div class="review">
                <x-avatar :src="$r->user->avatar_url" :name="$r->user->name" :size="40" />
                <div>
                    <b style="color:var(--ink)">{{ $r->user->name }}</b>
                    <span class="muted small"> · {{ $r->created_at->diffForHumans() }}</span><br>
                    <span class="small muted">untuk {{ $r->product->name }}</span><br>
                    <x-stars :value="$r->rating" :size="14" />
                    @if($r->comment)<p>{{ $r->comment }}</p>@endif
                    <x-review-photos :review="$r" />
                    @if($r->reply)<div class="reply-box"><b>Balasan Anda</b>{{ $r->reply }}</div>@endif
                    <details style="margin-top:.5rem"><summary class="small" style="cursor:pointer;color:var(--primary);font-weight:600">{{ $r->reply ? 'Ubah balasan' : 'Balas ulasan' }}</summary>
                        <form method="POST" action="{{ route('partner.reviews.reply', $r->id) }}" style="margin-top:.5rem">@csrf
                            <div class="field"><textarea name="reply" rows="2" maxlength="600" required placeholder="Terima kasih atas ulasannya…">{{ $r->reply }}</textarea></div>
                            <button class="btn sm" type="submit">Kirim balasan</button>
                        </form>
                    </details>
                </div>
            </div>
        @endforeach
    </div>
    {{ $reviews->links() }}
@endif
@endsection
