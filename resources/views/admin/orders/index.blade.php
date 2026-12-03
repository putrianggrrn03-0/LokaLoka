@extends('layouts.panel')
@section('title', 'Pesanan')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Transaksi</span><h1>Pesanan</h1></div>
    <a class="btn outline sm" href="{{ route('admin.orders.export', array_filter(['status' => $status, 'q' => $search])) }}"><x-icon name="receipt" :size="15" /> Ekspor CSV</a>
</div>

<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ ! $status ? 'active' : '' }}" href="{{ route('admin.orders.index', array_filter(['q' => $search])) }}">Semua ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Order::STATUS as $key => $label)
        <a class="chip {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.orders.index', array_filter(['status' => $key, 'q' => $search])) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<form class="filter-row" method="GET" action="{{ route('admin.orders.index') }}">
    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode pesanan, pembeli, atau toko…" aria-label="Cari pesanan">
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($orders->isEmpty())
    <div class="empty">Tidak ada pesanan.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Toko</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($orders as $o)
                <tr>
                    <td><b style="color:var(--ink)">{{ $o->code }}</b><br><span class="muted small">{{ $o->created_at->translatedFormat('d M Y, H:i') }}</span></td>
                    <td class="small">{{ $o->user->name }}</td>
                    <td class="small">{{ $o->shop->name }}</td>
                    <td>@rp($o->total)</td>
                    <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                    <td><a class="btn outline sm" href="{{ route('admin.orders.show', $o->code) }}">Detail</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endif
@endsection
