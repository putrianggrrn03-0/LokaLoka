@extends('layouts.account')
@section('title', 'Pesanan Saya')

@section('account')
<h1 class="page-title">Pesanan saya</h1>

<div class="tabs">
    <a class="{{ ! $status ? 'active' : '' }}" href="{{ route('orders.index') }}">Semua</a>
    @foreach(\App\Models\Order::STATUS as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" href="{{ route('orders.index', ['status' => $key]) }}">
            {{ $label }} @if(($counts[$key] ?? 0) > 0)<span class="n">{{ $counts[$key] }}</span>@endif
        </a>
    @endforeach
</div>

@if($orders->isEmpty())
    <div class="empty">
        <x-icon name="receipt" :size="40" />
        <p style="margin:.8rem 0 1.2rem">Belum ada pesanan{{ $status ? ' dengan status ini' : '' }}.</p>
        <a class="btn" href="{{ route('catalog') }}">Mulai belanja</a>
    </div>
@else
    @foreach($orders as $o)
        <section class="panel order-card">
            <div class="order-head">
                <span><b style="color:var(--ink)">{{ $o->shop->name }}</b> · <span class="muted">{{ $o->code }} · {{ $o->created_at->translatedFormat('d M Y') }}</span></span>
                <span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span>
            </div>
            <div class="order-body">
                @foreach($o->items->take(2) as $it)
                    <div class="order-line">
                        <div class="order-thumb">
                            @if($it->image_url)<img src="{{ $it->image_url }}" alt="">@else<div class="ph ph-{{ $it->id % 4 }}"><x-icon name="package" :size="20" /></div>@endif
                        </div>
                        <div>
                            <b style="color:var(--ink)">{{ $it->product_name }}</b>
                            @if($it->variant_name)<div class="small muted">Varian: {{ $it->variant_name }}</div>@endif
                            <div class="small muted">{{ $it->qty }} × @rp($it->unit_price)</div>
                        </div>
                    </div>
                @endforeach
                @if($o->items->count() > 2)<p class="small muted" style="margin:.3rem 0 0">+{{ $o->items->count() - 2 }} produk lainnya</p>@endif
            </div>
            <div class="order-foot">
                <span>
                    Total <b style="color:var(--ink);font-size:1.05rem">@rp($o->total)</b>
                    @if($o->discount > 0)<span class="badge approved" style="margin-left:.3rem">Hemat @rp($o->discount)</span>@endif
                    @if($o->shipment?->tracking_number ?? $o->tracking_number)<br><span class="small muted">Resi: {{ $o->shipment?->tracking_number ?? $o->tracking_number }}</span>@endif
                </span>
                <div class="actions">
                    @if($o->status === 'pending_payment')<a class="btn sm" href="{{ route('orders.show', $o->code) }}">Bayar sekarang</a>@endif
                    <a class="btn outline sm" href="{{ route('orders.show', $o->code) }}">Lihat detail</a>
                </div>
            </div>
        </section>
    @endforeach
    {{ $orders->links() }}
@endif
@endsection
