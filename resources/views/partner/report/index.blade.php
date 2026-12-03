@extends('layouts.panel')
@section('title', 'Laporan Penjualan')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Penjualan</span><h1>Laporan penjualan</h1></div>
</div>

<h2 style="margin:.2rem 0 .8rem;font-size:1.15rem">Pendapatan &amp; pesanan per hari, minggu, bulan, tahun</h2>
@include('reports._periodic', ['route' => 'partner.report'])

<h2 style="margin:1.8rem 0 .8rem;font-size:1.15rem">Ringkasan penjualan</h2>
<div class="chips" style="margin-bottom:1.2rem">
    @foreach($periods as $key => $label)
        <a class="chip {{ (string) $period === (string) $key ? 'active' : '' }}" href="{{ route('partner.report', ['periode' => $key]) }}">{{ $label }}</a>
    @endforeach
</div>

<div class="stat-grid" style="grid-template-columns:repeat(3,1fr)">
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.3rem">@rp($revenue)</b><span>Pendapatan (pesanan selesai)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b>{{ $ordersDone }}</b><span>Pesanan selesai</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="package" :size="22" /></span><div><b>{{ $itemsSold }}</b><span>Barang terjual</span></div></div>
</div>

@if($commission > 0 || $commissionUnpaid > 0)
    <div class="panel" style="margin-bottom:1.2rem">
        <h3>Komisi platform</h3>
        <dl class="kv">
            <dt>Komisi periode ini</dt><dd>@rp($commission)</dd>
            <dt>Pendapatan bersih</dt><dd>@rp($revenue - $commission)</dd>
            <dt>Komisi belum dibayar (semua waktu)</dt><dd><b style="color:var(--ink)">@rp($commissionUnpaid)</b></dd>
        </dl>
        <p class="muted small" style="margin:.6rem 0 0">Pembeli membayar langsung ke rekening toko Anda. Komisi Lokaloka ({{ rtrim(rtrim(number_format((float) config('lokaloka.commission_percent'), 2), '0'), '.') }}% dari harga produk, tanpa ongkir) ditagihkan oleh admin dan ditandai lunas setelah Anda mentransfernya.</p>
    </div>
@endif

<section class="panel" style="margin-bottom:1.2rem">
    <h3>Pendapatan harian</h3>
    @if($daily->isEmpty())
        <p class="muted" style="margin:0">Belum ada pesanan selesai pada periode ini.</p>
    @else
        <div class="bars">
            @foreach($daily as $d)
                <div class="bar" style="height:{{ max(4, (int) round($d->revenue / $maxDaily * 100)) }}%" title="{{ \Carbon\Carbon::parse($d->day)->translatedFormat('d M') }}: {{ \App\Support\Money::rp($d->revenue) }} ({{ $d->orders }} pesanan)"></div>
            @endforeach
        </div>
        <div class="bar-labels">
            <span>{{ \Carbon\Carbon::parse($daily->first()->day)->translatedFormat('d M') }}</span>
            <span>{{ \Carbon\Carbon::parse($daily->last()->day)->translatedFormat('d M') }}</span>
        </div>
    @endif
</section>

<div class="two-col">
    <section class="panel">
        <h3>Produk terlaris</h3>
        @if($top->isEmpty())
            <p class="muted" style="margin:0">Belum ada data.</p>
        @else
            <div class="table-wrap" style="border:0">
                <table>
                    <thead><tr><th>Produk</th><th>Terjual</th><th class="text-right">Pendapatan</th></tr></thead>
                    <tbody>
                    @foreach($top as $t)
                        <tr><td><b style="color:var(--ink)">{{ $t->product_name }}</b></td><td>{{ $t->qty }}</td><td class="text-right">@rp($t->revenue)</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <h3>Semua pesanan menurut status</h3>
        <div class="table-wrap" style="border:0">
            <table><tbody>
            @foreach(\App\Models\Order::STATUS as $key => $label)
                <tr><td>{{ $label }}</td><td class="text-right"><b style="color:var(--ink)">{{ $statusCounts[$key] ?? 0 }}</b></td></tr>
            @endforeach
            </tbody></table>
        </div>
    </section>
</div>
@endsection
