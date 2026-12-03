@extends('layouts.app')
@section('title', 'Kupon & Promo')

@section('content')
<div class="container page-pad">
    <x-back :href="route('home')" />
    <div class="promo-hero">
        <span class="eyebrow">Hemat lebih banyak</span>
        <h1>Kupon &amp; Promo</h1>
        <p>Salin kode kupon, lalu tempel di halaman checkout. Satu kupon berlaku untuk satu checkout.</p>
    </div>

    @if($strip)
        @include('home._banner', ['b' => $strip, 'cls' => 'bn-strip'])
    @endif

    <section style="margin-top:1.5rem">
        <div class="section-head"><h2>Kupon dari Lokaloka</h2></div>
        @if($platform->isEmpty())
            <div class="empty">Belum ada kupon platform saat ini. Pantau terus halaman ini.</div>
        @else
            <div class="ticket-grid">
                @foreach($platform as $c)
                    @include('coupons._ticket', ['c' => $c, 'mode' => 'copy', 'note' => ($usedByMe[$c->id] ?? 0) >= $c->per_user_limit && auth()->check() ? 'Sudah Anda pakai' : null])
                @endforeach
            </div>
        @endif
    </section>

    @if($shopCoupons->isNotEmpty())
    <section style="margin-top:2rem">
        <div class="section-head"><h2>Kupon dari toko</h2></div>
        <div class="ticket-grid">
            @foreach($shopCoupons as $c)
                @include('coupons._ticket', ['c' => $c, 'mode' => 'copy', 'note' => ($usedByMe[$c->id] ?? 0) >= $c->per_user_limit && auth()->check() ? 'Sudah Anda pakai' : null])
            @endforeach
        </div>
    </section>
    @endif
</div>
@push('scripts')
@once
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.tk-copy'); if (!b) return;
    var code = b.dataset.code;
    if (navigator.clipboard) navigator.clipboard.writeText(code);
    var old = b.textContent; b.textContent = 'Tersalin ✓';
    setTimeout(function () { b.textContent = old; }, 1600);
});
</script>
@endonce
@endpush
@endsection
