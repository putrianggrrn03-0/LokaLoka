@extends('layouts.panel')
@section('title', 'Paket '.$shipment->tracking_number)

@section('panel')
<x-back :href="route('partner.shipments.index')" label="Kembali ke pengiriman" />
<div class="main-head">
    <div><span class="eyebrow">Paket</span><h1 style="font-family:ui-monospace,Menlo,Consolas,monospace">{{ $shipment->tracking_number }}</h1>
        <span class="muted small">Pesanan {{ $order->code }} · {{ $order->shop->name }}</span></div>
    <span class="badge {{ $shipment->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $shipment->status_label }}</span>
</div>

@if($order->isCod() && ! $order->paid_at)
    <div class="notice" style="margin-bottom:1.2rem"><x-icon name="wallet" :size="18" /><span><b>COD.</b> Tagih tunai <b>@rp($order->total)</b> dari penerima saat paket diserahkan. Setelah itu <b>setor @rp($order->cod_remit_due)</b> ke rekening penjual (ongkir menjadi hak Anda), lalu kirim foto bukti transfer dan bukti paket diterima lewat <a href="{{ route('chat.open', ['kind' => 'logistik', 'pesanan' => $order->code]) }}" style="color:inherit;text-decoration:underline">Chat penjual</a>. Info rekening penjual ada di sana.@if($order->cod_remit_confirmed_at) <b>Penjual sudah mengonfirmasi uang diterima.</b>@elseif($order->cod_remitted_at) Bukti transfer sudah terkirim.@endif</span></div>
@endif

@if($order->courier_fee > 0)
    <div class="notice" style="margin-bottom:1.2rem"><x-icon name="wallet" :size="18" /><span><b>Pendapatan Anda dari paket ini @rp($order->courier_net)</b> (ongkir @rp($order->courier_fee) − potongan platform @rp($order->courier_commission)). Masuk saldo setelah pesanan selesai. <a href="{{ route('partner.earnings.index') }}" style="color:inherit;text-decoration:underline">Lihat saldo</a></span></div>
@elseif($order->courier_partner_id && ! $order->isGateway())
    <div class="notice" style="margin-bottom:1.2rem"><x-icon name="wallet" :size="18" /><span>Pesanan ini dibayar di luar sistem (COD/transfer manual), jadi ongkirnya tidak masuk saldo Lokaloka.</span></div>
@endif

<div class="order-grid">
    <div>
        @unless($shipment->isFinal())
            <section class="panel" style="margin-bottom:1.2rem;border-color:#93C5FD">
                <h3>Perbarui status</h3>
                <form method="POST" action="{{ route('partner.shipments.update', $shipment->id) }}">
                    @csrf
                    <div class="row">
                        <div class="field"><label for="st">Status</label>
                            <select id="st" name="status" required>
                                @foreach(\App\Models\Shipment::FLOW as $s)<option value="{{ $s }}" @selected(old('status') === $s)>{{ \App\Models\Shipment::STATUS[$s][0] }}</option>@endforeach
                            </select></div>
                        <div class="field"><label for="loc">Lokasi (opsional)</label><input id="loc" type="text" name="location" maxlength="120" value="{{ old('location') }}" placeholder="Mis. Gudang Medan"></div>
                    </div>
                    <div class="field"><label for="nt">Catatan</label><input id="nt" type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Wajib bila gagal diantar / dikembalikan"></div>
                    <button class="btn" type="submit">Simpan status</button>
                </form>
            </section>
        @endunless

        @include('orders._tracking', ['shipment' => $shipment])

        <section class="panel">
            <h3>Isi paket</h3>
            @foreach($order->items as $it)<div class="small" style="padding:.3rem 0">{{ $it->qty }} × {{ $it->product_name }}@if($it->variant_name) ({{ $it->variant_name }})@endif</div>@endforeach
        </section>
    </div>

    <aside>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Antar ke</h3>
            <p style="margin:0"><b style="color:var(--ink)">{{ $order->recipient_name }}</b><br>{{ $order->recipient_phone }}<br>
                {{ $order->ship_address }}, {{ $order->ship_city }}, {{ $order->ship_province }} {{ $order->ship_postal }}</p>
            <hr class="divider">
            <h3 style="margin-top:0">Jemput dari</h3>
            <p style="margin:0"><b style="color:var(--ink)">{{ $order->shop->name }}</b><br>{{ $order->shop->address ?: $order->shop->city }}</p>
        </section>
        <section class="panel">
            <h3>Hubungi</h3>
            <div class="actions" style="flex-direction:column;align-items:stretch">
                <a class="btn outline" href="{{ route('chat.open', ['kind' => 'courier', 'order' => $order->code]) }}"><x-icon name="message" :size="16" /> Chat penerima</a>
                <a class="btn outline" href="{{ route('chat.open', ['kind' => 'logistik', 'pesanan' => $order->code]) }}"><x-icon name="message" :size="16" /> Chat penjual</a>
                <a class="btn outline" href="{{ route('help.create', ['pesanan' => $order->code]) }}"><x-icon name="shield" :size="16" /> Laporkan kendala</a>
            </div>
        </section>
    </aside>
</div>
@endsection
