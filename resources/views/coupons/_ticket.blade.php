{{-- Kartu kupon bergaya tiket. Butuh: $c (Coupon). Opsional: $mode = copy|apply|view, $note (alasan tak bisa dipakai), $used --}}
@php
    $mode = $mode ?? 'copy';
    $note = $note ?? null;
    $tone = ['percent' => 't-pct', 'fixed' => 't-fix', 'free_shipping' => 't-ship'][$c->type] ?? 't-pct';
    $big = match ($c->type) {
        'percent' => $c->value.'%',
        'fixed' => 'Rp '.($c->value >= 1000 ? number_format($c->value / 1000, 0, ',', '.').'rb' : $c->value),
        default => 'Gratis',
    };
    $sub = match ($c->type) { 'percent' => 'DISKON', 'fixed' => 'POTONGAN', default => 'ONGKIR' };
@endphp
<div class="ticket {{ $tone }} {{ $note ? 'is-off' : '' }}">
    <div class="tk-stub"><b>{{ $big }}</b><small>{{ $sub }}</small></div>
    <div class="tk-body">
        <div class="tk-top">
            <b class="tk-title">{{ $c->title }}</b>
            <span class="tk-scope">{{ $c->scope === 'platform' ? 'Lokaloka' : ($c->shop?->name ?? 'Toko') }}</span>
        </div>
        <ul class="tk-terms">
            @if($c->min_subtotal > 0)<li>Min. belanja Rp {{ number_format($c->min_subtotal, 0, ',', '.') }}</li>@endif
            @if($c->max_discount)<li>Maks. potongan Rp {{ number_format($c->max_discount, 0, ',', '.') }}</li>@endif
            <li>{{ $c->ends_at ? 'Berlaku s.d. '.$c->ends_at->translatedFormat('d M Y') : 'Tanpa batas waktu' }}</li>
            @if($c->quota !== null)<li>Sisa {{ max(0, $c->quota - $c->used_count) }} kuota</li>@endif
        </ul>
        @if($c->quota)<div class="tk-bar"><i style="width:{{ min(100, (int) round($c->used_count / $c->quota * 100)) }}%"></i></div>@endif
        <div class="tk-foot">
            <code class="tk-code">{{ $c->code }}</code>
            @if($note)
                <span class="tk-note">{{ $note }}</span>
            @elseif($mode === 'apply')
                <button type="submit" class="btn sm" formaction="{{ route('checkout.coupon') }}" name="coupon" value="{{ $c->code }}" formnovalidate>Pakai</button>
            @elseif($mode === 'copy')
                <button type="button" class="btn sm outline tk-copy" data-code="{{ $c->code }}">Salin kode</button>
            @endif
        </div>
    </div>
</div>
