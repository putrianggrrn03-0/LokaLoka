@extends('layouts.panel')
@section('title', 'Pesanan '.$order->code)

@section('panel')
@php $cmp = $order->complaints()->latest()->first(); @endphp
@if($cmp)<div class="notice {{ $cmp->isActive() ? 'bad' : 'info' }}" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span><b>Komplain {{ $cmp->code }}: {{ $cmp->status_label }}.</b> <a href="{{ route('partner.complaints.show', $cmp->code) }}" style="color:inherit;text-decoration:underline">Buka komplain</a></span></div>@endif
<x-back :href="route('partner.orders.index')" label="Kembali ke pesanan" />

<div class="main-head">
    <div>
        <span class="eyebrow">Pesanan</span>
        <h1>{{ $order->code }}</h1>
        <span class="muted small">{{ $order->created_at->translatedFormat('d M Y, H:i') }} · {{ $order->user->name }}</span>
    </div>
    <span class="badge {{ $order->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $order->status_label }}</span>
</div>

@if($order->isCod() && ! in_array($order->status, ['completed', 'cancelled'], true))
    <div class="notice info" style="margin-bottom:1.2rem"><x-icon name="wallet" :size="18" /><span><b>Pesanan COD.</b> Pembeli membayar tunai @rp($order->total) saat barang diterima. Pastikan pesanan dikirim dengan layanan yang mendukung COD atau diantar sendiri.</span></div>
@elseif($order->isGateway() && $order->paid_at)
    <div class="notice ok" style="margin-bottom:1.2rem"><x-icon name="check" :size="18" /><span><b>Dibayar online</b> dan sudah diterima platform. Dana masuk ke saldo Anda setelah pesanan selesai (lihat menu Saldo &amp; pencairan).</span></div>
@endif

<div class="order-grid">
    <div>
        {{-- Tindakan sesuai status --}}
        @if($order->status === 'pending_payment')
            <div class="notice" style="margin-bottom:1.2rem"><x-icon name="clock" :size="18" />
                <span><b>Menunggu pembayaran dari pembeli.</b> @if($order->payment_note)Bukti sebelumnya Anda tolak: {{ $order->payment_note }}@endif</span></div>

        @elseif($order->status === 'awaiting_confirmation')
            <section class="panel" style="margin-bottom:1.2rem;border-color:#FCD34D">
                <h3><x-icon name="wallet" :size="18" /> Periksa bukti pembayaran</h3>
                <p class="muted">Pastikan nominal <b style="color:var(--ink)">@rp($order->total)</b> sudah masuk ke rekening {{ $order->shop->bank_name }} {{ $order->shop->bank_account }}.</p>
                @if($order->payment_proof_path)
                    <a href="{{ route('partner.orders.proof', $order->code) }}" target="_blank" rel="noopener"><img class="proof-img" src="{{ route('partner.orders.proof', $order->code) }}" alt="Bukti pembayaran"></a>
                @endif
                <div class="actions" style="margin-top:1rem;align-items:flex-start">
                    <form method="POST" action="{{ route('partner.orders.confirm', $order->code) }}">@csrf
                        <button class="btn" type="submit"><x-icon name="check" :size="16" /> Pembayaran sesuai</button>
                    </form>
                    <form class="inline-reject" method="POST" action="{{ route('partner.orders.reject', $order->code) }}" style="margin:0">@csrf
                        <input type="text" name="reason" placeholder="Alasan menolak bukti" required maxlength="300">
                        <button class="btn danger sm" type="submit">Tolak bukti</button>
                    </form>
                </div>
            </section>

        @elseif($order->status === 'processing')
            <section class="panel" style="margin-bottom:1.2rem;border-color:#93C5FD">
                <h3><x-icon name="truck" :size="18" /> Kirim pesanan</h3>
                <p class="muted">Pembayaran sudah dikonfirmasi. Kemas pesanan, serahkan ke kurir, lalu isi nomor resi.</p>
                <form method="POST" action="{{ route('partner.orders.ship', $order->code) }}" id="ship-form">
                    @csrf
                    <div class="field">
                        <label>Cara pengiriman</label>
                        <label class="addr-opt"><input type="radio" name="mode" value="partner" @checked(old('mode', $couriers->isNotEmpty() ? 'partner' : 'manual') === 'partner') @disabled($couriers->isEmpty())>
                            <span class="box"><b>Kurir mitra Lokaloka</b>Resi dibuat otomatis, kurir menjemput, pembeli bisa melacak dan chat kurir.@if($couriers->isEmpty()) <i>(belum ada kurir mitra aktif)</i>@endif</span></label>
                        <label class="addr-opt"><input type="radio" name="mode" value="manual" @checked(old('mode', $couriers->isNotEmpty() ? 'partner' : 'manual') === 'manual')>
                            <span class="box"><b>Kurir lain (JNE, J&amp;T, SiCepat, dll.)</b>Isi nama kurir dan nomor resi sendiri.</span></label>
                    </div>
                    <div id="ship-partner" class="field">
                        <label for="cp">Pilih kurir mitra</label>
                        <select id="cp" name="courier_partner_id">
                            @foreach($couriers as $c)<option value="{{ $c->id }}" @selected((int) old('courier_partner_id') === $c->id)>{{ $c->business_name }} · {{ $c->city }}</option>@endforeach
                        </select>
                    </div>
                    <div id="ship-manual" class="row">
                        <div class="field"><label for="courier">Kurir</label><input id="courier" type="text" name="courier" placeholder="JNE, J&T, SiCepat, ..." maxlength="60" value="{{ old('courier') }}"></div>
                        <div class="field"><label for="tracking_number">Nomor resi</label><input id="tracking_number" type="text" name="tracking_number" maxlength="60" value="{{ old('tracking_number') }}"></div>
                    </div>
                    <button class="btn" type="submit"><x-icon name="truck" :size="16" /> Tandai dikirim</button>
                </form>
                <script>
                (function(){var f=document.getElementById('ship-form');function t(){var m=f.querySelector('input[name=mode]:checked');var p=m&&m.value==='partner';document.getElementById('ship-partner').style.display=p?'':'none';document.getElementById('ship-manual').style.display=p?'none':'';}
                f.querySelectorAll('input[name=mode]').forEach(function(r){r.addEventListener('change',t)});t();})();
                </script>
            </section>

        @elseif($order->status === 'shipped')
            @include('orders._tracking', ['shipment' => $order->shipment])
            @if($order->hasDeliveryProblem())
                @php
                    $maxReship = (int) config('lokaloka.max_reship');
                    $reshipLeft = max(0, $maxReship + 1 - $order->shipments()->count());
                    $isReturned = $order->shipment->status === 'returned';
                @endphp
                <section class="panel" style="margin-bottom:1.2rem;border-color:#FCA5A5">
                    <h3><x-icon name="shield" :size="18" /> {{ $isReturned ? 'Paket dikembalikan ke Anda' : 'Paket gagal diantar' }}: pilih tindakan</h3>
                    <p class="muted" style="margin-top:0">Dana pembeli masih ditahan platform dan <b>tidak masuk saldo Anda</b> sampai pesanan selesai. Pilih salah satu: <b>kirim ulang paket</b> ke pembeli, atau <b>kembalikan dana</b> (pesanan dibatalkan{{ $isReturned ? ' dan stok kembali' : '' }}).</p>

                    @if($reshipLeft > 0)
                        <h4 style="margin:1rem 0 .4rem">1. Kirim ulang paket <small class="muted">(sisa kesempatan: {{ $reshipLeft }}x)</small></h4>
                        <form method="POST" action="{{ route('partner.orders.reship', $order->code) }}" id="reship-form">
                            @csrf
                            <div class="field">
                                <label class="addr-opt"><input type="radio" name="mode" value="partner" @checked(old('mode', $couriers->isNotEmpty() ? 'partner' : 'manual') === 'partner') @disabled($couriers->isEmpty())>
                                    <span class="box"><b>Kurir mitra Lokaloka</b>Resi baru dibuat otomatis.@if($couriers->isEmpty()) <i>(belum ada kurir mitra aktif)</i>@endif</span></label>
                                <label class="addr-opt"><input type="radio" name="mode" value="manual" @checked(old('mode', $couriers->isNotEmpty() ? 'partner' : 'manual') === 'manual')>
                                    <span class="box"><b>Kurir lain (JNE, J&amp;T, SiCepat, dll.)</b>Isi nama kurir dan nomor resi baru.</span></label>
                            </div>
                            <div id="reship-partner" class="field">
                                <label for="rcp">Pilih kurir mitra</label>
                                <select id="rcp" name="courier_partner_id">
                                    @foreach($couriers as $c)<option value="{{ $c->id }}" @selected((int) old('courier_partner_id') === $c->id)>{{ $c->business_name }} · {{ $c->city }}</option>@endforeach
                                </select>
                            </div>
                            <div id="reship-manual" class="row">
                                <div class="field"><label for="rcourier">Kurir</label><input id="rcourier" type="text" name="courier" maxlength="60" value="{{ old('courier') }}"></div>
                                <div class="field"><label for="rtracking">Nomor resi baru</label><input id="rtracking" type="text" name="tracking_number" maxlength="60" value="{{ old('tracking_number') }}"></div>
                            </div>
                            <button class="btn" type="submit" onclick="return confirm('Kirim ulang paket ini?')"><x-icon name="truck" :size="16" /> Kirim ulang</button>
                        </form>
                        <script>
                        (function(){var f=document.getElementById('reship-form');function t(){var m=f.querySelector('input[name=mode]:checked');var p=m&&m.value==='partner';document.getElementById('reship-partner').style.display=p?'':'none';document.getElementById('reship-manual').style.display=p?'none':'';}
                        f.querySelectorAll('input[name=mode]').forEach(function(r){r.addEventListener('change',t)});t();})();
                        </script>
                    @else
                        <div class="notice bad" style="margin:1rem 0"><x-icon name="x" :size="18" /><span>Batas kirim ulang ({{ $maxReship }}x) sudah tercapai. Silakan kembalikan dana ke pembeli.</span></div>
                    @endif

                    <h4 style="margin:1.4rem 0 .4rem">{{ $reshipLeft > 0 ? '2. ' : '' }}Kembalikan dana ke pembeli</h4>
                    <form method="POST" action="{{ route('partner.orders.refund', $order->code) }}" onsubmit="return confirm('Batalkan pesanan dan kembalikan dana Rp {{ number_format($order->total, 0, ',', '.') }} ke pembeli?')">
                        @csrf
                        <div class="field"><label for="rfn">Catatan untuk pembeli (opsional)</label><input id="rfn" type="text" name="note" maxlength="200" placeholder="Mis. Mohon maaf, paket tidak dapat dikirim ulang"></div>
                        <button class="btn danger" type="submit">Batalkan dan kembalikan dana</button>
                        <p class="muted small" style="margin:.5rem 0 0">@if($order->isGateway())Pembeli membayar online: admin akan memproses refund lewat dashboard Midtrans.@else Pesanan COD: pembeli belum membayar apa pun, jadi tidak ada uang yang perlu dikembalikan.@endif</p>
                    </form>
                </section>
            @endif
            @if($order->shipment && ! $order->shipment->courier_partner_id && ! $order->shipment->isFinal())
                <section class="panel" style="margin-bottom:1.2rem">
                    <h3>Perbarui status pengiriman</h3>
                    <p class="muted small" style="margin-top:0">Untuk kurir di luar Lokaloka, perbarui sesuai pelacakan di situs kurir tersebut.</p>
                    <form method="POST" action="{{ route('partner.orders.track', $order->code) }}">@csrf
                        <div class="row">
                            <div class="field"><label for="ts">Status</label><select id="ts" name="status">
                                @foreach(['in_transit', 'out_for_delivery', 'delivered', 'failed', 'returned'] as $st)<option value="{{ $st }}">{{ \App\Models\Shipment::STATUS[$st][0] }}</option>@endforeach</select></div>
                            <div class="field"><label for="tn">Catatan</label><input id="tn" type="text" name="note" maxlength="255"></div>
                        </div>
                        <button class="btn outline" type="submit">Simpan</button>
                    </form>
                </section>
            @endif
            <p class="muted small" style="margin:0 0 1.2rem">Pesanan selesai setelah pembeli menekan "Pesanan diterima" atau otomatis {{ (int) config('lokaloka.auto_complete_days') }} hari setelah paket tiba.</p>

        @elseif($order->status === 'completed')
            <div class="notice ok" style="margin-bottom:1.2rem"><x-icon name="check" :size="18" />
                <span><b>Pesanan selesai</b> pada {{ $order->completed_at?->translatedFormat('d M Y, H:i') }}. Kurir {{ $order->courier }}, resi {{ $order->tracking_number }}.</span></div>

        @elseif($order->status === 'cancelled')
            <div class="notice bad" style="margin-bottom:1.2rem"><x-icon name="x" :size="18" />
                <span><b>Pesanan dibatalkan.</b> {{ $order->cancel_reason }}</span></div>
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
    </div>

    <aside>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Ringkasan</h3>
            <div class="sum-row"><span class="muted">Subtotal</span><span>@rp($order->subtotal)</span></div>
            <div class="sum-row"><span class="muted">Ongkir @if($order->shipping_distance)<small>(± {{ number_format($order->shipping_distance, 1, ',', '.') }} km)</small>@endif</span><span>@rp($order->shipping_cost)</span></div>
            @if($order->discount > 0)
                <div class="sum-row"><span class="muted">Potongan {{ $order->coupon_code }} <small>({{ $order->discount_by === 'shop' ? 'ditanggung toko' : 'ditanggung Lokaloka' }})</small></span><span>− @rp($order->discount)</span></div>
            @endif
            <div class="sum-row"><span class="muted">Metode bayar</span><span>{{ $order->method_label }}</span></div>
            <div class="sum-row total"><span>Total dibayar pembeli</span><span>@rp($order->total)</span></div>
            <div class="sum-row"><span class="muted">Komisi platform ({{ rtrim(rtrim(number_format($order->commission_rate, 2, ',', ''), '0'), ',') }}%)</span><span>− @rp($order->commission_amount)</span></div>
            @if($order->courier_fee > 0)
                <div class="sum-row"><span class="muted">Ongkir diteruskan ke kurir mitra</span><span>− @rp($order->courier_fee)</span></div>
            @endif
            <div class="sum-row"><span class="muted">Pendapatan bersih Anda</span><b>@rp($order->seller_net)</b></div>
            @if($order->isCod() && $order->shipment?->courier_partner_id)
                <div class="sum-row"><span class="muted">Setoran COD dari kurir</span><span>@if($order->cod_remit_confirmed_at)<span class="badge approved">Diterima @rp($order->cod_remit_amount)</span>@elseif($order->cod_remitted_at)<span class="badge pending">Menunggu konfirmasi Anda</span>@else<span class="badge rejected">Belum disetor</span>@endif</span></div>
            @endif
            <div style="display:grid;gap:.5rem;margin-top:.8rem">
                <a class="btn outline sm block" href="{{ route('chat.open', ['kind' => 'store', 'pesanan' => $order->code]) }}"><x-icon name="message" :size="15" /> Chat pembeli</a>
                @if($order->shipment?->courier_partner_id)
                    <a class="btn outline sm block" href="{{ route('chat.open', ['kind' => 'logistik', 'pesanan' => $order->code]) }}"><x-icon name="truck" :size="15" /> Chat kurir</a>
                @endif
                <a class="btn outline sm block" href="{{ route('invoice.show', $order->code) }}" target="_blank" rel="noopener"><x-icon name="receipt" :size="15" /> Cetak faktur</a>
                <a class="btn outline sm block" href="{{ route('help.create', ['pesanan' => $order->code]) }}"><x-icon name="shield" :size="15" /> Laporkan kendala ke admin</a>
            </div>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Kirim ke</h3>
            <p style="margin:0"><b style="color:var(--ink)">{{ $order->recipient_name }}</b><br>
                {{ $order->recipient_phone }}<br>
                {{ $order->ship_address }}, {{ $order->ship_city }}, {{ $order->ship_province }} {{ $order->ship_postal }}</p>
            @if($order->note)<hr class="divider"><p class="small" style="margin:0"><b>Catatan pembeli:</b> {{ $order->note }}</p>@endif
        </section>

        @if(in_array($order->status, ['pending_payment', 'awaiting_confirmation', 'processing']))
            <form class="panel" method="POST" action="{{ route('partner.orders.cancel', $order->code) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                @csrf
                <h3>Batalkan pesanan</h3>
                <div class="field"><input type="text" name="reason" placeholder="Alasan pembatalan" required maxlength="300"></div>
                <button class="btn danger block" type="submit">Batalkan</button>
            </form>
        @endif
    </aside>
</div>
@endsection
