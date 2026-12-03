@extends('layouts.panel')
@section('title', 'Komisi')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Transaksi</span><h1>Komisi platform</h1>
        <span class="muted small">Tarif saat ini {{ rtrim(rtrim(number_format($rate, 2), '0'), '.') }}% dari subtotal produk (tanpa ongkir). Atur lewat <code>LOKALOKA_COMMISSION</code> di .env.</span></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(2,1fr);max-width:560px">
    <div class="panel stat"><span class="ico"><x-icon name="percent" :size="22" /></span><div><b style="font-size:1.2rem">@rp($totalCommission)</b><span>Total komisi (pesanan selesai)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.2rem">@rp($totalUnpaid)</b><span>Belum dibayar penjual</span></div></div>
</div>

@if($rows->isEmpty())
    <div class="empty">Belum ada komisi. Komisi tercatat dari pesanan yang selesai.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Toko</th><th>Pesanan selesai</th><th>Nilai transaksi</th><th>Total komisi</th><th>Belum dibayar</th><th></th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td><b style="color:var(--ink)">{{ $r->shop?->name ?? 'Toko dihapus' }}</b></td>
                    <td>{{ $r->orders }}</td>
                    <td>@rp($r->gmv)</td>
                    <td>@rp($r->commission)</td>
                    <td>@if($r->unpaid > 0)<b style="color:var(--ink)">@rp($r->unpaid)</b> <span class="muted small">({{ $r->unpaid_orders }} pesanan)</span>@else<span class="badge approved">Lunas</span>@endif</td>
                    <td>
                        @if($r->unpaid > 0 && $r->shop)
                            <form method="POST" action="{{ route('admin.commissions.paid', $r->shop->id) }}" onsubmit="return confirm('Tandai komisi toko ini lunas? Lakukan setelah transfer diterima.')">@csrf
                                <button class="btn outline sm" type="submit"><x-icon name="check" :size="14" /> Tandai lunas</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
