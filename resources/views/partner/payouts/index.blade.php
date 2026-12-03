@extends('layouts.panel')
@section('title', 'Saldo & Pencairan')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Keuangan</span><h1>Saldo &amp; pencairan</h1></div></div>

<div class="stat-grid">
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.25rem">@rp($available)</b><span>Saldo tersedia</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="clock" :size="22" /></span><div><b style="font-size:1.25rem">@rp($inProcess)</b><span>Dalam proses (belum selesai)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b style="font-size:1.25rem">@rp($requested)</b><span>Menunggu transfer admin</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="check" :size="22" /></span><div><b style="font-size:1.25rem">@rp($withdrawn)</b><span>Sudah dicairkan</span></div></div>
</div>

<div class="two-col">
    <section class="panel">
        <h3>Ajukan pencairan</h3>
        <p class="muted small">Saldo berasal dari pesanan <b>bayar online</b> yang sudah selesai, dikurangi komisi platform. Pesanan COD dan transfer manual tidak masuk saldo karena uangnya Anda terima langsung.</p>
        @if($shop->hasBankInfo())
            <dl class="kv" style="margin:.8rem 0"><dt>Rekening tujuan</dt><dd>{{ $shop->bank_name }} · {{ $shop->bank_account }} a.n. {{ $shop->bank_holder }}</dd></dl>
            <form id="payout-form" method="POST" action="{{ route('partner.payouts.store') }}">@csrf
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
                    <button class="btn" type="submit" name="mode" value="all" @disabled($available < $min) onclick="return confirm('Ajukan pencairan seluruh saldo tersedia?')"><x-icon name="wallet" :size="16" /> Cairkan semua @rp($available)</button>
                    <button class="btn outline" type="submit" name="mode" value="selected" id="pick-btn" disabled onclick="return confirm('Ajukan pencairan untuk pesanan yang dicentang?')">Cairkan yang dipilih <span id="pick-sum"></span></button>
                </div>
                <div class="muted small" style="margin-top:.5rem">Minimal pencairan @rp($min). Untuk mencairkan sebagian, centang pesanan di tabel "Rincian saldo" di bawah.</div>
            </form>
        @else
            <div class="notice bad"><x-icon name="x" :size="18" /><span>Rekening toko belum diisi. <a href="{{ route('partner.shop.edit') }}" style="color:inherit;text-decoration:underline">Lengkapi di Profil toko</a>.</span></div>
        @endif
    </section>

    <section class="panel">
        <h3>Riwayat pencairan</h3>
        @forelse($payouts as $p)
            <a class="mini-row" href="{{ route('partner.payouts.show', $p->id) }}">
                <div><b>@rp($p->amount)</b><span>{{ $p->code }} · {{ $p->created_at->translatedFormat('d M Y') }}@if($p->admin_note) · {{ $p->admin_note }}@endif</span></div>
                <span class="badge {{ $p->status_class }}">{{ $p->status_label }}</span>
            </a>
        @empty
            <p class="muted" style="margin:0">Belum ada pencairan.</p>
        @endforelse
        {{ $payouts->links() }}
    </section>
</div>

<section class="panel" style="margin-top:1.2rem">
    <h3>Rincian saldo per pesanan <small class="muted">(pembayaran online)</small></h3>
    @if($ledger->isEmpty())
        <p class="muted" style="margin:0">Belum ada pesanan bayar online. Pesanan yang dibayar pembeli lewat QRIS, VA, atau e-wallet akan muncul di sini.</p>
    @else
        <div class="table-wrap">
            <table class="ledger">
                <thead><tr><th style="width:34px"></th><th>Pesanan</th><th>Dibayar</th><th>Total</th><th>Komisi</th><th>Bersih untuk Anda</th><th>Status saldo</th></tr></thead>
                <tbody>
                @foreach($ledger as $o)
                    @php $free = ! $o->payout && $o->status === 'completed' && ! $o->refund_status; @endphp
                    <tr>
                        <td>@if($free && $shop->hasBankInfo())<input type="checkbox" class="pick" form="payout-form" name="orders[]" value="{{ $o->id }}" data-net="{{ $o->seller_net }}" aria-label="Pilih {{ $o->code }}">@endif</td>
                        <td><a href="{{ route('partner.orders.show', $o->code) }}">{{ $o->code }}</a></td>
                        <td>{{ $o->paid_at?->translatedFormat('d M, H:i') }}</td>
                        <td>@rp($o->total)</td>
                        <td>− @rp($o->commission_amount)</td>
                        <td><b>@rp($o->seller_net)</b></td>
                        <td>
                            @if($o->payout)<span class="badge {{ $o->payout->status_class }}">{{ $o->payout->status === 'paid' ? 'Sudah dicairkan' : 'Dalam pencairan' }} · {{ $o->payout->code }}</span>
                            @elseif($o->status === 'completed')<span class="badge approved">Tersedia</span>
                            @else<span class="badge pending">Ditahan sampai pesanan selesai</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted small" style="margin:.7rem 0 0">Saldo menjadi <b>tersedia</b> setelah paket tiba dan pembeli menekan "Pesanan diterima", atau otomatis {{ config('lokaloka.auto_complete_days') }} hari setelah paket tiba.</p>
        <p class="muted small" style="margin:.4rem 0 0">Bila paket diantar <b>kurir mitra Lokaloka</b>, ongkirnya diteruskan ke kurir dan dikurangkan dari kolom "Bersih untuk Anda".</p>
    @endif
</section>
@push('scripts')
@once
<script>
(function () {
    var boxes = document.querySelectorAll('.pick'), btn = document.getElementById('pick-btn'), sum = document.getElementById('pick-sum');
    var min = {{ (int) $min }};
    if (!btn) return;
    function upd() {
        var t = 0, n = 0;
        boxes.forEach(function (b) { if (b.checked) { t += parseInt(b.dataset.net, 10) || 0; n++; } });
        btn.disabled = n === 0 || t < min;
        sum.textContent = n ? '(' + n + ' pesanan · Rp ' + t.toLocaleString('id-ID') + (t < min ? ' — kurang dari minimal' : '') + ')' : '';
    }
    boxes.forEach(function (b) { b.addEventListener('change', upd); });
    upd();
})();
</script>
@endonce
@endpush
@endsection
