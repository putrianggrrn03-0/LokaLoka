@extends('layouts.panel')
@section('title', 'Pesanan '.$order->code)

@section('panel')
@php $cmp = $order->complaints()->latest()->first(); @endphp
@if($cmp)<div class="notice {{ $cmp->isActive() ? 'bad' : 'info' }}" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span><b>Komplain {{ $cmp->code }}: {{ $cmp->status_label }}.</b> <a href="{{ route('admin.complaints.show', $cmp->code) }}" style="color:inherit;text-decoration:underline">Buka komplain</a></span></div>@endif
<x-back :href="route('admin.orders.index')" label="Kembali ke pesanan" />

<div class="main-head">
    <div>
        <span class="eyebrow">Pesanan</span>
        <h1>{{ $order->code }}</h1>
        <span class="muted small">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</span>
    </div>
    <span class="badge {{ $order->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $order->status_label }}</span>
</div>

@if($order->status === 'cancelled')
    <div class="notice bad" style="margin-bottom:1.2rem"><x-icon name="x" :size="18" /><span><b>Dibatalkan.</b> {{ $order->cancel_reason }}</span></div>
@endif

<div class="order-grid">
    <div>
        @if($order->shipment)
            @include('orders._tracking', ['shipment' => $order->shipment])
        @endif
        <section class="panel order-card" style="margin-bottom:1.2rem">
            <div class="order-head"><b style="color:var(--ink)">Produk dipesan</b></div>
            <div class="order-body">
                @foreach($order->items as $it)
                    <div class="order-line">
                        <div class="order-thumb">
                            @if($it->image_url)<img src="{{ $it->image_url }}" alt="">@else<div class="ph ph-{{ $it->id % 4 }}"><x-icon name="package" :size="20" /></div>@endif
                        </div>
                        <div style="flex:1">
                            <b style="color:var(--ink)">{{ $it->product_name }}</b>
                            @if($it->variant_name)<div class="small muted">Varian: {{ $it->variant_name }}</div>@endif
                            <div class="small muted">{{ $it->qty }} × @rp($it->unit_price)</div>
                        </div>
                        <b style="color:var(--ink)">@rp($it->subtotal)</b>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Pembayaran &amp; pengiriman</h3>
            <dl class="kv">
                <dt>Dibayar</dt><dd>{{ $order->paid_at ? $order->paid_at->translatedFormat('d M Y, H:i') : 'Belum' }}</dd>
                <dt>Rekening toko</dt><dd>{{ $order->shop->hasBankInfo() ? $order->shop->bank_name.' · '.$order->shop->bank_account.' a.n. '.$order->shop->bank_holder : 'Belum diisi' }}</dd>
                <dt>Kurir</dt><dd>{{ $order->courier ?: '-' }}</dd>
                <dt>No. resi</dt><dd>{{ $order->tracking_number ?: '-' }}</dd>
                <dt>Dikirim</dt><dd>{{ $order->shipped_at ? $order->shipped_at->translatedFormat('d M Y, H:i') : '-' }}</dd>
                <dt>Selesai</dt><dd>{{ $order->completed_at ? $order->completed_at->translatedFormat('d M Y, H:i') : '-' }}</dd>
            </dl>
            @if($order->payment_proof_path)
                <hr class="divider">
                <b style="color:var(--ink)">Bukti pembayaran</b>
                <div style="margin-top:.6rem"><a href="{{ route('admin.orders.proof', $order->code) }}" target="_blank" rel="noopener"><img class="proof-img" src="{{ route('admin.orders.proof', $order->code) }}" alt="Bukti pembayaran"></a></div>
            @endif
        </section>
    </div>

    <aside>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Ringkasan</h3>
            <div class="sum-row"><span class="muted">Subtotal</span><span>@rp($order->subtotal)</span></div>
            <div class="sum-row"><span class="muted">Ongkir @if($order->shipping_distance)<small>(± {{ number_format($order->shipping_distance, 1, ',', '.') }} km)</small>@endif</span><span>@rp($order->shipping_cost)</span></div>
            <div class="sum-row"><span class="muted">Metode bayar</span><span>{{ $order->method_label }}@if($order->refund_status === 'needed') · <b style="color:#991B1B">perlu refund</b>@endif</span></div>
            @if($order->discount > 0)
                <div class="sum-row"><span class="muted">Potongan {{ $order->coupon_code }} <small>({{ $order->discount_by === 'shop' ? 'ditanggung toko' : 'ditanggung Lokaloka' }})</small></span><span>− @rp($order->discount)</span></div>
            @endif
            <div class="sum-row total"><span>Total</span><span>@rp($order->total)</span></div>
            <div style="display:grid;gap:.5rem;margin-top:.8rem">
                <a class="btn outline sm block" href="{{ route('invoice.show', $order->code) }}" target="_blank" rel="noopener"><x-icon name="receipt" :size="15" /> Faktur</a>
                <a class="btn outline sm block" href="{{ route('admin.users.show', $order->user_id) }}"><x-icon name="user" :size="15" /> Data lengkap pembeli</a>
            </div>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Pihak terkait</h3>
            <p style="margin:0 0 .8rem"><span class="muted small">Pembeli</span><br>
                <a href="{{ route('admin.buyers.show', $order->user->id) }}" style="font-weight:600;color:var(--primary)">{{ $order->user->name }}</a><br><span class="muted small">{{ $order->user->email }}</span></p>
            <p style="margin:0"><span class="muted small">Toko</span><br>
                @if($order->shop->partner)<a href="{{ route('admin.partners.show', $order->shop->partner->id) }}" style="font-weight:600;color:var(--primary)">{{ $order->shop->name }}</a>@else<b>{{ $order->shop->name }}</b>@endif</p>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Kirim ke</h3>
            <p style="margin:0"><b style="color:var(--ink)">{{ $order->recipient_name }}</b><br>
                {{ $order->recipient_phone }}<br>
                {{ $order->ship_address }}, {{ $order->ship_city }}, {{ $order->ship_province }} {{ $order->ship_postal }}</p>
            @if($order->note)<hr class="divider"><p class="small" style="margin:0"><b>Catatan pembeli:</b> {{ $order->note }}</p>@endif
        </section>

        @if(in_array($order->status, ['pending_payment', 'awaiting_confirmation', 'processing'], true))
            <form class="panel" method="POST" action="{{ route('admin.orders.cancel', $order->code) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                @csrf
                <h3>Intervensi admin</h3>
                <div class="field"><input type="text" name="reason" placeholder="Alasan pembatalan" required maxlength="300"></div>
                <button class="btn danger block" type="submit">Batalkan pesanan</button>
            </form>
        @endif
    </aside>
</div>
@endsection
