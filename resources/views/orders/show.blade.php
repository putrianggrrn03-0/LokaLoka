@extends('layouts.account')
@section('title', 'Pesanan '.$order->code)

@section('account')
@php
    $cancelled = $order->status === 'cancelled';
    $stage = ['pending_payment' => 0, 'awaiting_confirmation' => 1, 'processing' => 2, 'shipped' => 3, 'completed' => 4][$order->status] ?? 0;
    $steps = [
        ['Pesanan dibuat', $order->created_at],
        ['Dibayar', $order->paid_at],
        ['Diproses', $order->paid_at],
        ['Dikirim', $order->shipped_at],
        ['Selesai', $order->completed_at],
    ];
    // Indeks langkah: 0 dibuat, 1 menunggu konfirmasi (dianggap tahap "Dibayar"), 2 diproses, 3 dikirim, 4 selesai
@endphp
<x-back :href="route('orders.index')" label="Kembali ke pesanan" />

<div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center;margin-bottom:1.2rem">
    <div>
        <h1 class="page-title" style="margin-bottom:.2rem">{{ $order->code }}</h1>
        <span class="muted small">Tanggal pembelian {{ $order->created_at->translatedFormat('d M Y, H:i') }} · {{ $order->shop->name }}</span>
    </div>
    <span class="badge {{ $order->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $order->status_label }}</span>
</div>

@if($cancelled)
    <div class="notice bad" style="margin-bottom:1.2rem">
        <x-icon name="x" :size="18" />
        <span><b>Pesanan dibatalkan.</b> {{ $order->cancel_reason }}</span>
    </div>
@else
    <section class="panel" style="margin-bottom:1.2rem;padding-bottom:.6rem">
        <ol class="timeline">
            @foreach($steps as $i => [$label, $time])
                @php $cls = $i < $stage || ($i === $stage && $order->status === 'completed') ? 'done' : ($i === $stage ? 'now' : ''); @endphp
                <li class="{{ $cls }}">{{ $label }}@if($cls === 'done' && $time)<small>{{ $time->translatedFormat('d M') }}</small>@endif</li>
            @endforeach
        </ol>
    </section>
@endif

@if(request('bayar') === 'sukses' && $order->paid_at)
    <div class="pay-success" role="status">
        <span class="ps-ico"><x-icon name="check" :size="26" /></span>
        <div><b>Pembayaran berhasil!</b><span>@rp($order->total) diterima pada {{ $order->paid_at->translatedFormat('l, d M Y') }} pukul {{ $order->paid_at->format('H:i:s') }}. Pesanan Anda sedang diproses penjual.</span></div>
    </div>
@endif

<div class="order-grid">
    <div>
        {{-- Pembayaran --}}
        @if($order->status === 'pending_payment' && $order->isGateway())
            @php $pay = $order->payment; $active = $pay && $pay->isActive(); $channels = config('lokaloka.payment.channels'); $ins = app(\App\Services\PaymentService::class)->instructions($pay); @endphp
            <section class="panel" id="pay-card" style="margin-bottom:1.2rem;border-color:#FCD34D" data-url="{{ route('orders.paystatus', $order->code) }}" data-sig="{{ md5(json_encode($ins)) }}" data-pstatus="{{ $pay?->status }}" data-left="{{ $active ? max(0, now()->diffInSeconds($pay->expires_at, false)) : 0 }}">
                <h3><x-icon name="wallet" :size="18" /> Selesaikan pembayaran online</h3>
                @if($groupOrders->count() > 1)
                    <p class="muted small" style="margin-bottom:.6rem">Satu pembayaran untuk {{ $groupOrders->count() }} pesanan: {{ $groupOrders->pluck('code')->implode(', ') }}.</p>
                @endif
                <dl class="kv" style="margin-bottom:1rem">
                    <dt>Total bayar</dt><dd style="font-size:1.2rem;font-weight:800">@rp($pay?->amount ?? $groupOrders->sum('total'))</dd>
                    @if($active)<dt>Bayar sebelum</dt><dd><b id="countdown">--:--</b> <span class="muted small">({{ $pay->expires_at->translatedFormat('H:i') }})</span></dd>@endif
                </dl>

                @if($ins)
                    <div class="pay-ins">
                        <div class="pay-ins-h"><x-icon name="wallet" :size="16" /> {{ $ins['label'] }}@if($ins['bank']) · {{ $ins['bank'] }}@endif</div>
                        @if($ins['va'])
                            @if($ins['biller'])<div class="small muted">Kode perusahaan</div><div class="pay-num">{{ $ins['biller'] }}</div>@endif
                            <div class="small muted">{{ $ins['biller'] ? 'Kode pembayaran' : 'Nomor Virtual Account' }}</div>
                            <div class="pay-num" id="va-num">{{ $ins['va'] }}</div>
                            <button type="button" class="btn outline sm" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $ins['va'] }}'); this.textContent='Tersalin ✓'">Salin nomor</button>
                        @endif
                        @if($ins['qr'])
                            <img class="pay-qr" src="{{ $ins['qr'] }}" alt="Kode QR pembayaran" width="220" height="220">
                            <div class="small muted">Scan dengan aplikasi bank / e-wallet apa pun.</div>
                        @endif
                        @if($ins['deeplink'])<a class="btn sm" href="{{ $ins['deeplink'] }}" target="_blank" rel="noopener">Buka aplikasi e-wallet</a>@endif
                        <div class="small" style="margin-top:.6rem">Transfer <b>tepat @rp($pay->amount)</b>. Status berubah otomatis begitu pembayaran masuk — tidak perlu unggah bukti.</div>
                    </div>
                @endif

                @if($pay && $pay->status === 'failed')
                    <div class="notice bad" style="margin-bottom:1rem"><x-icon name="x" :size="18" /><span><b>Pembayaran belum berhasil</b> (ditolak atau dibatalkan oleh bank/e-wallet). Pesanan Anda masih <b>menunggu pembayaran</b>; coba lagi atau ganti metode di bawah.</span></div>
                @elseif(! $active)
                    <div class="notice" style="margin-bottom:1rem"><x-icon name="clock" :size="18" /><span>{{ $pay ? 'Kode pembayaran sebelumnya sudah kedaluwarsa atau tidak berlaku.' : 'Kode pembayaran belum dibuat.' }} Buat kode baru untuk membayar.</span></div>
                @endif

                <form method="POST" action="{{ route('orders.pay', $order->code) }}">
                    @csrf
                    <div class="field">
                        <label for="channel">Jenis pembayaran</label>
                        <select id="channel" name="channel">
                            @foreach($channels as $k => $c)<option value="{{ $k }}" @selected(($pay?->channel ?? 'all') === $k)>{{ $c['label'] }}</option>@endforeach
                        </select>
                    </div>
                    <button class="btn lg" type="submit"><x-icon name="wallet" :size="18" /> {{ $active ? ($ins ? 'Ganti metode pembayaran' : 'Bayar sekarang') : 'Buat kode pembayaran baru' }}</button>
                </form>
                <button type="button" id="check-pay" class="btn outline" style="margin-top:.6rem"><x-icon name="clock" :size="16" /> Saya sudah bayar — cek status</button>
                <span id="check-msg" class="small muted" style="margin-left:.5rem"></span>
                <p class="muted small" style="margin:.8rem 0 0">Sudah membayar? Halaman ini terbarui otomatis begitu pembayaran terkonfirmasi. @if($order->expires_at)Pesanan dibatalkan otomatis bila belum dibayar sampai {{ $order->expires_at->translatedFormat('d M, H:i') }}.@endif</p>
            </section>
            <script>
            (function () {
                var card = document.getElementById('pay-card'); if (!card) return;
                var left = parseInt(card.dataset.left, 10) || 0, cd = document.getElementById('countdown');
                function fmt(s) { var m = Math.floor(s / 60), r = s % 60; return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0'); }
                setInterval(function () { if (left > 0) { left--; if (cd) cd.textContent = fmt(left); if (left === 0) location.reload(); } }, 1000);
                if (cd && left > 0) cd.textContent = fmt(left);
                function poll(force) {
                    return fetch(card.dataset.url + (force ? '?force=1' : ''), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            if (d.order_status !== 'pending_payment') { location.href = location.pathname + '?bayar=sukses'; return d; }
                            if (d.sig !== card.dataset.sig || (d.payment_status || '') !== card.dataset.pstatus) { location.reload(); }
                            return d;
                        });
                }
                setInterval(function () { poll(false).catch(function () {}); }, 4000);
                var btn = document.getElementById('check-pay'), msg = document.getElementById('check-msg');
                if (btn) btn.addEventListener('click', function () {
                    btn.disabled = true; msg.textContent = 'Memeriksa…';
                    poll(true).then(function (d) { if (d && d.order_status === 'pending_payment') msg.textContent = 'Belum ada pembayaran masuk. Coba lagi beberapa saat.'; })
                        .catch(function () { msg.textContent = 'Gagal memeriksa. Coba lagi.'; })
                        .then(function () { setTimeout(function () { btn.disabled = false; }, 3000); });
                });
            })();
            </script>
        @elseif($order->status === 'pending_payment')
            <section class="panel" style="margin-bottom:1.2rem;border-color:#FCD34D">
                <h3><x-icon name="wallet" :size="18" /> Selesaikan pembayaran</h3>
                @if($order->payment_note)
                    <div class="notice bad" style="margin-bottom:1rem"><span><b>Bukti sebelumnya ditolak penjual:</b> {{ $order->payment_note }}</span></div>
                @endif
                <p class="muted" style="margin-bottom:.8rem">Transfer sesuai total pesanan ke rekening berikut, lalu unggah bukti transfer.</p>
                <dl class="kv" style="margin-bottom:1rem">
                    <dt>Bank</dt><dd>{{ $order->shop->bank_name ?: '-' }}</dd>
                    <dt>No. rekening</dt><dd style="font-size:1.1rem;letter-spacing:.04em">{{ $order->shop->bank_account ?: '-' }}</dd>
                    <dt>Atas nama</dt><dd>{{ $order->shop->bank_holder ?: '-' }}</dd>
                    <dt>Jumlah transfer</dt><dd style="font-size:1.1rem;font-weight:800">@rp($order->total)</dd>
                </dl>
                <form method="POST" action="{{ route('orders.proof', $order->code) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field">
                        <label for="proof">Bukti transfer</label>
                        <input id="proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                        <div class="hint">JPG, PNG, atau WebP, maksimal 3 MB.</div>
                    </div>
                    <button class="btn" type="submit"><x-icon name="upload" :size="16" /> Kirim bukti pembayaran</button>
                </form>
            </section>
        @elseif($order->status === 'awaiting_confirmation')
            <section class="panel" style="margin-bottom:1.2rem">
                <div class="notice info" style="margin-bottom:1rem"><x-icon name="clock" :size="18" /><span>Bukti pembayaran sudah dikirim. Menunggu konfirmasi dari penjual.</span></div>
                @if($order->payment_proof_path)
                    <a href="{{ route('orders.proof.view', $order->code) }}" target="_blank" rel="noopener"><img class="proof-img" src="{{ route('orders.proof.view', $order->code) }}" alt="Bukti pembayaran"></a>
                @endif
            </section>
        @endif

        @if($order->isCod() && ! in_array($order->status, ['completed', 'cancelled'], true))
            <div class="notice info" style="margin-bottom:1.2rem"><x-icon name="wallet" :size="18" /><span><b>Bayar di tempat (COD).</b> Siapkan uang tunai @rp($order->total) saat barang diterima.</span></div>
        @elseif($order->isGateway() && $order->paid_at)
            <div class="notice ok" style="margin-bottom:1.2rem"><x-icon name="check" :size="18" /><span><b>Pembayaran online diterima</b>{{ $order->payment?->payment_type ? ' via '.str_replace('_', ' ', $order->payment->payment_type) : '' }} pada {{ $order->paid_at->translatedFormat('d M Y, H:i') }}.</span></div>
        @endif

        @if($order->shipment)
            @include('orders._tracking', ['shipment' => $order->shipment])
        @elseif($order->status === 'shipped' || $order->status === 'completed')
            <section class="panel" style="margin-bottom:1.2rem">
                <h3><x-icon name="truck" :size="18" /> Pengiriman</h3>
                <dl class="kv">
                    <dt>Kurir</dt><dd>{{ $order->courier ?: '-' }}</dd>
                    <dt>No. resi</dt><dd>{{ $order->tracking_number ?: '-' }}</dd>
                    <dt>Dikirim</dt><dd>{{ $order->shipped_at?->translatedFormat('d M Y, H:i') ?: '-' }}</dd>
                </dl>
            </section>
        @endif

        {{-- Daftar produk --}}
        <section class="panel order-card" style="margin-bottom:1.2rem">
            <div class="order-head"><b style="color:var(--ink)">Produk dipesan</b></div>
            <div class="order-body">
                @foreach($order->items as $it)
                    @php $rev = $it->product_id ? ($reviewed[$it->product_id] ?? null) : null; @endphp
                    <div style="margin-bottom:1rem">
                        <div class="order-line">
                            <div class="order-thumb">
                                @if($it->image_url)<img src="{{ $it->image_url }}" alt="">@else<div class="ph ph-{{ $it->id % 4 }}"><x-icon name="package" :size="20" /></div>@endif
                            </div>
                            <div style="flex:1">
                                @if($it->product)
                                    <a href="{{ route('product.show', $it->product->slug) }}" style="font-weight:600;color:var(--ink);text-decoration:none">{{ $it->product_name }}</a>
                                @else
                                    <b style="color:var(--ink)">{{ $it->product_name }}</b>
                                @endif
                                @if($it->variant_name)<div class="small muted">Varian: {{ $it->variant_name }}</div>@endif
                                <div class="small muted">{{ $it->qty }} × @rp($it->unit_price)</div>
                            </div>
                            <b style="color:var(--ink)">@rp($it->subtotal)</b>
                        </div>

                        @if($order->status === 'completed' && $it->product_id)
                            @if($rev)
                                <div class="review-form">
                                    <x-stars :value="$rev->rating" :size="14" /> <span class="small muted">Ulasan Anda</span>
                                    @if($rev->comment)<p style="margin:.3rem 0 0">{{ $rev->comment }}</p>@endif
                                    <x-review-photos :review="$rev" />
                                </div>
                            @else
                                <form class="review-form" method="POST" action="{{ route('reviews.store', [$order->code, $it->id]) }}" enctype="multipart/form-data">
                                    @csrf
                                    <label>Beri ulasan untuk produk ini</label>
                                    <div class="rate-pick">
                                        @for($i = 5; $i >= 1; $i--)
                                            <label><input type="radio" name="rating" value="{{ $i }}" required><span>{{ $i }} <x-icon name="star" :size="13" /></span></label>
                                        @endfor
                                    </div>
                                    <textarea name="comment" maxlength="1000" style="min-height:70px;margin-bottom:.6rem" placeholder="Ceritakan pengalaman Anda (opsional)"></textarea>
                                    <div class="field" style="margin-bottom:.6rem">
                                        <label for="photos-{{ $it->id }}" class="small" style="font-weight:600">Foto produk (opsional, maksimal 3)</label>
                                        <input id="photos-{{ $it->id }}" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="3">
                                        <div class="hint">JPG, PNG, atau WebP, maksimal 2 MB per foto.</div>
                                    </div>
                                    <button class="btn sm" type="submit">Kirim ulasan</button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <aside>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Rincian pembayaran</h3>
            <div class="sum-row"><span class="muted">Subtotal ({{ $order->items->sum('qty') }} barang)</span><span>@rp($order->subtotal)</span></div>
            <div class="sum-row"><span class="muted">Ongkir <small>@if($order->ship_service)({{ ucfirst($order->ship_service) }}@if($order->ship_eta) · {{ $order->ship_eta }}@endif@if($order->shipping_weight) · {{ number_format($order->shipping_weight / 1000, 1, ',', '.') }} kg@endif)@elseif($order->shipping_distance)(± {{ number_format($order->shipping_distance, 1, ',', '.') }} km)@endif</small></span><span>@if((int) $order->shipping_cost === 0)Gratis @else @rp($order->shipping_cost)@endif</span></div>
            @if($order->discount > 0)
                <div class="sum-row"><span class="muted">Potongan @if($order->coupon_code)<span class="badge approved">{{ $order->coupon_code }}</span>@endif</span><span style="color:var(--ok)">− @rp($order->discount)</span></div>
            @endif
            <div class="sum-row total"><span>Total</span><span>@rp($order->total)</span></div>
            @if($order->discount > 0)<div class="small" style="color:var(--ok);margin-top:.3rem">Anda hemat @rp($order->discount) di pesanan ini.</div>@endif
            <hr class="divider">
            <dl class="kv">
                <dt>Metode bayar</dt><dd>{{ $order->method_label }}</dd>
                <dt>Tgl. pembelian</dt><dd>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</dd>
                <dt>Tgl. bayar</dt><dd>{{ $order->paid_at?->translatedFormat('d M Y, H:i') ?: 'Belum dibayar' }}</dd>
                @if($order->shipment?->tracking_number ?? $order->tracking_number)<dt>No. resi</dt><dd><b style="font-family:ui-monospace,Menlo,Consolas,monospace">{{ $order->shipment?->tracking_number ?? $order->tracking_number }}</b></dd>@endif
                @if($order->completed_at)<dt>Selesai</dt><dd>{{ $order->completed_at->translatedFormat('d M Y, H:i') }}</dd>@endif
            </dl>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Alamat pengiriman</h3>
            <p style="margin:0"><b style="color:var(--ink)">{{ $order->recipient_name }}</b><br>
                {{ $order->recipient_phone }}<br>
                {{ $order->ship_address }}, {{ $order->ship_city }}, {{ $order->ship_province }} {{ $order->ship_postal }}</p>
            @if($order->note)<hr class="divider"><p class="small muted" style="margin:0">Catatan: {{ $order->note }}</p>@endif
        </section>

        @php $cmp = $order->complaints()->latest()->first(); @endphp
        @if($cmp)
            <div class="notice {{ $cmp->isActive() ? 'bad' : 'info' }}" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span><b>Komplain {{ $cmp->code }}: {{ $cmp->status_label }}.</b> @if($cmp->isActive())Dana Anda tetap ditahan sampai ada keputusan. @endif<a href="{{ route('complaints.show', $cmp->code) }}" style="color:inherit;text-decoration:underline">Buka komplain</a></span></div>
        @endif

        @if($order->status === 'shipped')
            @php $sh = $order->shipment; $arrived = ! $sh || $sh->status === 'delivered'; @endphp
            @if($cmp && $cmp->isActive())
                {{-- Pesanan ditahan: tombol diterima disembunyikan selama komplain berjalan --}}
            @elseif($arrived)
                <form method="POST" action="{{ route('orders.receive', $order->code) }}" onsubmit="return confirm('Pesanan sudah Anda terima dengan baik?')">
                    @csrf
                    <button class="btn lg block" type="submit"><x-icon name="check" :size="18" /> Pesanan diterima</button>
                </form>
            @elseif(in_array($sh->status, ['failed', 'returned'], true))
                <div class="notice bad" style="margin-bottom:1rem"><x-icon name="truck" :size="18" /><span><b>{{ $sh->status_label }}.</b> Penjual wajib <b>mengirim ulang paket</b> atau <b>mengembalikan dana</b> Anda. Dana Anda aman dan tetap ditahan platform. Bila penjual tidak menanggapi, ajukan komplain di bawah.</span></div>
            @else
                <div class="notice info" style="margin-bottom:1rem"><x-icon name="truck" :size="18" /><span><b>{{ $sh->status_label }}.</b> Tombol "Pesanan diterima" akan muncul setelah kurir menandai paket terkirim. Anda bisa memantau perjalanan paket pada riwayat pengiriman.</span></div>
            @endif
            @if(app(\App\Services\ComplaintService::class)->eligible($order))
                <a class="btn outline block" style="margin-top:.6rem" href="{{ route('complaints.create', $order->code) }}"><x-icon name="shield" :size="16" /> Ada masalah? Ajukan komplain</a>
            @endif
        @endif

        @if($order->status === 'pending_payment')
            <form method="POST" action="{{ route('orders.cancel', $order->code) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <button class="btn danger block" type="submit">Batalkan pesanan</button>
            </form>
        @endif

        <div style="display:grid;gap:.6rem;margin-top:.7rem">
            <a class="btn outline block" href="{{ route('chat.open', ['kind' => 'store', 'pesanan' => $order->code]) }}"><x-icon name="message" :size="16" /> Chat toko</a>
            @if($order->shipment?->courier_partner_id && $order->status === 'shipped')
                <a class="btn outline block" href="{{ route('chat.open', ['kind' => 'courier', 'pesanan' => $order->code]) }}"><x-icon name="truck" :size="16" /> Chat kurir</a>
            @endif
            <a class="btn outline block" href="{{ route('invoice.show', $order->code) }}" target="_blank" rel="noopener"><x-icon name="receipt" :size="16" /> Cetak faktur</a>
            <a class="btn outline block" href="{{ route('help.create', ['pesanan' => $order->code]) }}"><x-icon name="shield" :size="16" /> Laporkan kendala</a>
            <a class="btn outline block" href="{{ route('shop.show', $order->shop->slug) }}"><x-icon name="store" :size="16" /> Kunjungi toko</a>
        </div>
    </aside>
</div>
@endsection
