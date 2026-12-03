@extends('layouts.panel')
@section('title', 'Pesanan')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Penjualan</span><h1>Pesanan masuk</h1></div>
</div>

<div class="tabs">
    <a class="{{ ! $status ? 'active' : '' }}" href="{{ route('partner.orders.index') }}">Semua</a>
    @foreach(\App\Models\Order::STATUS as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('partner.orders.index', ['status' => $key]) }}">
            {{ $label }} @if(($counts[$key] ?? 0) > 0)<span class="n">{{ $counts[$key] }}</span>@endif
        </a>
    @endforeach
</div>

@if($orders->isEmpty())
    <div class="empty">Belum ada pesanan{{ $status ? ' dengan status ini' : '' }}.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Produk</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($orders as $o)
                <tr>
                    <td><b style="color:var(--ink)">{{ $o->code }}</b><br><span class="muted small">{{ $o->created_at->translatedFormat('d M Y, H:i') }}</span></td>
                    <td>{{ $o->user->name }}<br><span class="muted small">{{ $o->ship_city }}</span></td>
                    <td class="small">
                        @foreach($o->items->take(2) as $it){{ $it->qty }}× {{ \Illuminate\Support\Str::limit($it->product_name, 28) }}<br>@endforeach
                        @if($o->items->count() > 2)<span class="muted">+{{ $o->items->count() - 2 }} lainnya</span>@endif
                    </td>
                    <td><b style="color:var(--ink)">@rp($o->total)</b></td>
                    <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                    <td><a class="btn {{ in_array($o->status, ['awaiting_confirmation', 'processing']) ? '' : 'outline' }} sm" href="{{ route('partner.orders.show', $o->code) }}">{{ $o->status === 'awaiting_confirmation' ? 'Periksa' : ($o->status === 'processing' ? 'Kirim' : 'Detail') }}</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endif
@endsection
