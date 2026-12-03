@extends('layouts.panel')
@section('title', 'Pencairan '.$payout->code)

@section('panel')
<x-back :href="route('partner.payouts.index')" label="Kembali ke saldo" />
<div class="main-head">
    <div><span class="eyebrow">Pencairan dana</span><h1>{{ $payout->code }}</h1><span class="muted small">Diajukan {{ $payout->created_at->translatedFormat('d M Y, H:i') }}</span></div>
    <span class="badge {{ $payout->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $payout->status_label }}</span>
</div>

<div class="two-col">
    <section class="panel">
        <dl class="kv">
            <dt>Jumlah</dt><dd style="font-size:1.2rem;font-weight:800">@rp($payout->amount)</dd>
            <dt>Rekening</dt><dd>{{ $payout->bank_name }} · {{ $payout->bank_account }} a.n. {{ $payout->bank_holder }}</dd>
            @if($payout->processed_at)<dt>Diproses</dt><dd>{{ $payout->processed_at->translatedFormat('d M Y, H:i') }}</dd>@endif
            @if($payout->reference)<dt>No. referensi transfer</dt><dd><b>{{ $payout->reference }}</b></dd>@endif
            @if($payout->admin_note)<dt>Catatan</dt><dd>{{ $payout->admin_note }}</dd>@endif
        </dl>
        @if($payout->status === 'requested')
            <form method="POST" action="{{ route('partner.payouts.cancel', $payout->id) }}" onsubmit="return confirm('Batalkan pengajuan ini? Saldo kembali tersedia.')" style="margin-top:1rem">@csrf
                <button class="btn outline" type="submit">Batalkan pengajuan</button>
            </form>
        @endif
    </section>

    <section class="panel">
        <h3>Pesanan yang dicairkan</h3>
        <div class="table-wrap">
            <table class="ledger">
                <thead><tr><th>Pesanan</th><th>Total</th><th>Komisi</th><th>Bersih</th></tr></thead>
                <tbody>
                @foreach($payout->orders as $o)
                    <tr><td><a href="{{ route('partner.orders.show', $o->code) }}">{{ $o->code }}</a></td><td>@rp($o->total)</td><td>− @rp($o->commission_amount)</td><td><b>@rp($o->seller_net)</b></td></tr>
                @endforeach
                @if($payout->orders->isEmpty())<tr><td colspan="4" class="muted">Tidak ada pesanan terkait.</td></tr>@endif
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
