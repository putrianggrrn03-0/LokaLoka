@extends('layouts.panel')
@section('title', 'Laporan platform')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Utama</span><h1>Laporan platform</h1></div></div>

<h2 style="margin:.2rem 0 .8rem;font-size:1.15rem">Pendapatan &amp; pesanan per hari, minggu, bulan, tahun</h2>
@include('reports._periodic', ['route' => 'admin.report'])
@include('admin.report._full')

<h2 style="margin:1.8rem 0 .8rem;font-size:1.15rem">Ringkasan platform</h2>
<div class="chips" style="margin-bottom:1.2rem">
    @foreach($periods as $key => $label)
        <a class="chip {{ (string) $period === (string) $key ? 'active' : '' }}" href="{{ route('admin.report', ['periode' => $key]) }}">{{ $label }}</a>
    @endforeach
</div>

<div class="stat-grid">
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.25rem">@rp($gmv)</b><span>Nilai transaksi (selesai)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b>{{ $ordersDone }}</b><span>Pesanan selesai (dari {{ $ordersCreated }} dibuat)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="package" :size="22" /></span><div><b>{{ $itemsSold }}</b><span>Barang terjual</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="users" :size="22" /></span><div><b>{{ $newBuyers }} / {{ $newPartners }}</b><span>Pembeli / mitra baru</span></div></div>
</div>

<section class="panel" style="margin-bottom:1.2rem">
    <h3>Transaksi harian</h3>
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
    <section class="panel" style="margin-bottom:1.2rem">
        <h3>Toko teratas</h3>
        @if($topShops->isEmpty())
            <p class="muted" style="margin:0">Belum ada data.</p>
        @else
            <div class="table-wrap" style="border:0"><table>
                <thead><tr><th>Toko</th><th>Pesanan</th><th class="text-right">Nilai</th></tr></thead>
                <tbody>
                @foreach($topShops as $t)
                    <tr><td><b style="color:var(--ink)">{{ $t->shop?->name ?? 'Toko dihapus' }}</b></td><td>{{ $t->orders }}</td><td class="text-right">@rp($t->revenue)</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="panel" style="margin-bottom:1.2rem">
        <h3>Produk terlaris</h3>
        @if($topProducts->isEmpty())
            <p class="muted" style="margin:0">Belum ada data.</p>
        @else
            <div class="table-wrap" style="border:0"><table>
                <thead><tr><th>Produk</th><th>Terjual</th><th class="text-right">Nilai</th></tr></thead>
                <tbody>
                @foreach($topProducts as $t)
                    <tr><td><b style="color:var(--ink)">{{ $t->product_name }}</b></td><td>{{ $t->qty }}</td><td class="text-right">@rp($t->revenue)</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="panel">
        <h3>Semua pesanan menurut status</h3>
        <div class="table-wrap" style="border:0"><table><tbody>
        @foreach(\App\Models\Order::STATUS as $key => $label)
            <tr><td>{{ $label }}</td><td class="text-right"><b style="color:var(--ink)">{{ $statusCounts[$key] ?? 0 }}</b></td></tr>
        @endforeach
        </tbody></table></div>
    </section>

    <section class="panel">
        <h3>Mitra menurut jenis</h3>
        <div class="table-wrap" style="border:0"><table><tbody>
        @foreach(\App\Models\Partner::TYPES as $key => $label)
            <tr><td>{{ $label }}</td><td class="text-right"><b style="color:var(--ink)">{{ $partnerCounts[$key] ?? 0 }}</b></td></tr>
        @endforeach
        </tbody></table></div>
    </section>
</div>
@endsection
