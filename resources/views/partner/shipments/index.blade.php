@extends('layouts.panel')
@section('title', 'Pengiriman')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Kurir</span><h1>Pengiriman saya</h1></div></div>

<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ $filter === 'aktif' ? 'active' : '' }}" href="{{ route('partner.shipments.index') }}">Aktif</a>
    @foreach(\App\Models\Shipment::STATUS as $key => [$label])
        <a class="chip {{ $filter === $key ? 'active' : '' }}" href="{{ route('partner.shipments.index', ['status' => $key]) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

@if($shipments->isEmpty())
    <div class="empty">Belum ada paket pada filter ini. Penjual dapat memilih Anda sebagai kurir saat mengirim pesanan.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Resi</th><th>Asal → Tujuan</th><th>Penerima</th><th>Status</th><th>Tagih</th><th></th></tr></thead>
            <tbody>
            @foreach($shipments as $s)
                <tr>
                    <td><b style="font-family:ui-monospace,Menlo,Consolas,monospace">{{ $s->tracking_number }}</b><br><span class="muted small">{{ $s->order->code }}</span></td>
                    <td class="small">{{ $s->order->shop->city }} → {{ $s->order->ship_city }}</td>
                    <td class="small">{{ $s->order->recipient_name }}</td>
                    <td><span class="badge {{ $s->status_class }}">{{ $s->status_label }}</span></td>
                    <td class="small">@if($s->order->isCod() && ! $s->order->paid_at)<b>COD @rp($s->order->total)</b>@else<span class="muted">Lunas</span>@endif</td>
                    <td><a class="btn outline sm" href="{{ route('partner.shipments.show', $s->id) }}">Buka</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $shipments->links() }}
@endif
@endsection
