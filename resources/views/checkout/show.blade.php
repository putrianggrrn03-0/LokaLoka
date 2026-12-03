@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<div class="container page-pad">
    <x-back :href="route('cart.index')" label="Kembali ke keranjang" />
    <h1 class="page-title">Checkout</h1>

    <form method="POST" action="{{ route('checkout.store') }}">
        @csrf
        <div class="cart-layout">
            <div>
                <section class="panel" style="margin-bottom:1.2rem">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
                        <h3 style="margin:0">Alamat pengiriman</h3>
                        <a class="link-more" href="{{ route('addresses.create', ['next' => 'checkout']) }}"><x-icon name="plus" :size="15" /> Alamat baru</a>
                    </div>
                    @foreach($addresses as $a)
                        <label class="addr-opt">
                            <input type="radio" name="address_id" value="{{ $a->id }}" @checked($selected->id === $a->id) required>
                            <span class="box">
                                <b>{{ $a->label }} @if($a->is_default)<span class="badge approved" style="margin-left:.3rem">Utama</span>@endif</b>
                                {{ $a->recipient_name }} · {{ $a->phone }}<br>
                                {{ $a->one_line }}
                            </span>
                        </label>
                    @endforeach
                </section>

                @foreach($cart->groups as $g)
                    <section class="panel cart-group">
                        <div class="cart-shop">
                            <x-avatar :src="$g->shop->logo_url" :name="$g->shop->name" :size="28" /> {{ $g->shop->name }}
                        </div>
                        @foreach($g->lines as $l)
                            <div class="cart-line" style="grid-template-columns:64px 1fr auto">
                                <div class="cart-thumb" style="width:64px;height:64px">
                                    @if($l->product->image_url)<img src="{{ $l->product->image_url }}" alt="">
                                    @else<div class="ph ph-{{ $l->product->id % 4 }}"><x-icon :name="$l->product->category->icon" :size="22" /></div>@endif
                                </div>
                                <div>
                                    <b style="color:var(--ink)">{{ $l->product->name }}</b>
                                    @if($l->variant)<div class="small muted">Varian: {{ $l->variant->name }}</div>@endif
                                    <div class="small muted">{{ $l->qty }} × @rp($l->unit)</div>
                                </div>
                                <div class="cart-sub">@rp($l->subtotal)</div>
                            </div>
                        @endforeach
                        <div class="cart-foot">
                            <span class="muted">Ongkir <small data-ship-note="{{ $g->shop->id }}">{{ $g->ship_note }}</small></span>
                            <b style="color:var(--ink)" data-ship-cost="{{ $g->shop->id }}">@rp($g->shipping)</b>
                        </div>
                        <div class="muted small ship-detail" data-ship-detail="{{ $g->shop->id }}" style="padding:0 0 .6rem"></div>
                        @if($cart->coupon)
                            <div class="cart-foot" data-disc-row="{{ $g->shop->id }}" style="{{ $g->discount > 0 ? '' : 'display:none' }}">
                                <span class="muted">Potongan kupon</span>
                                <b style="color:var(--green,#15803d)" data-disc="{{ $g->shop->id }}">− @rp($g->discount)</b>
                            </div>
                        @endif
                    </section>
                @endforeach

                <section class="panel" style="margin-bottom:1.2rem">
                    <h3 style="margin:0 0 .2rem">Layanan pengiriman</h3>
                    <p class="muted small" style="margin:0 0 .9rem">Ongkir dihitung dari jarak, berat produk, dan layanan yang Anda pilih.</p>
                    <div class="svc-list">
                        @foreach($serviceInfo as $key => $info)
                            <label class="svc-opt" data-svc="{{ $key }}">
                                <input type="radio" name="service" value="{{ $key }}" @checked(old('service', 'reguler') === $key)>
                                <span class="svc-body">
                                    <b>{{ $info['label'] }}</b> <span class="svc-eta muted small" data-svc-eta="{{ $key }}"></span>
                                    <span class="muted small" style="display:block">{{ $info['desc'] }}</span>
                                </span>
                                <b class="svc-price" data-svc-price="{{ $key }}"></b>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section class="panel pm-panel" style="margin-bottom:1.2rem">
                    <h3 style="margin:0 0 .2rem">Metode pembayaran</h3>
                    <p class="muted small" style="margin:0 0 1rem">Pilih cara bayar yang paling nyaman untuk Anda.</p>
                    @if($sim)
                        <div class="notice" style="margin-bottom:1rem;border-color:#FCD34D"><x-icon name="shield" :size="16" /><span><b>Mode uji coba.</b> Pembayaran online hanya simulasi, tanpa uang sungguhan.</span></div>
                    @endif
                    @php
                        $pmIcon = ['gateway' => 'wallet', 'cod' => 'package'];
                        $pmTag = ['gateway' => 'Otomatis', 'cod' => 'Tunai'];
                        $chipInfo = [
                            'all' => ['Semua metode', 'QRIS, VA, e-wallet'],
                            'qris' => ['QRIS', 'Scan dari aplikasi apa pun'],
                            'va' => ['Virtual Account', 'BCA · BNI · BRI · Mandiri'],
                            'ewallet' => ['E-wallet', 'GoPay · ShopeePay · DANA · OVO'],
                        ];
                        $pickMethod = old('method', $defaultMethod);
                    @endphp
                    <div class="pm-grid">
                        @foreach($methods as $key => $m)
                            <label class="pm-card {{ $m['ok'] ? '' : 'off' }}">
                                <input type="radio" name="method" value="{{ $key }}" @checked($pickMethod === $key && $m['ok']) @disabled(! $m['ok'])>
                                <span class="pm-ico"><x-icon :name="$pmIcon[$key]" :size="22" /></span>
                                <span class="pm-body">
                                    <b>{{ $m['label'] }} <em class="pm-tag {{ $key === 'gateway' ? 'good' : '' }}">{{ $pmTag[$key] }}</em></b>
                                    <small>{{ $m['ok'] ? $m['desc'] : $m['why'] }}</small>
                                </span>
                                <span class="pm-tick"><x-icon name="check" :size="14" /></span>
                            </label>
                            @if($key === 'gateway')
                                <div class="pm-sub" id="channel-box" style="display:none">
                                    <div class="small muted" style="margin-bottom:.5rem">Pilih jenis pembayaran online</div>
                                    <div class="pm-chips">
                                        @foreach($channels as $k => $ch)
                                            <label class="pm-chip">
                                                <input type="radio" name="channel" value="{{ $k }}" @checked(old('channel', 'all') === $k)>
                                                <span><b>{{ $chipInfo[$k][0] ?? $ch['label'] }}</b><small>{{ $chipInfo[$k][1] ?? '' }}</small></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="hint" style="margin-top:.6rem">Anda diarahkan ke halaman pembayaran aman. Kode berlaku {{ (int) config('lokaloka.payment.window_minutes') }} menit; jika lewat, minta kode baru dari halaman pesanan.</div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @if(collect($methods)->every(fn ($m) => ! $m['ok']))
                        <div class="notice bad" style="margin-top:1rem">Belum ada metode pembayaran yang tersedia untuk keranjang ini.</div>
                    @endif
                </section>

                <section class="panel">
                    <div class="field" style="margin:0">
                        <label for="note">Catatan untuk penjual (opsional)</label>
                        <textarea id="note" name="note" maxlength="300" style="min-height:80px" placeholder="Mis. mohon dibungkus rapi">{{ old('note') }}</textarea>
                    </div>
                </section>
            </div>

            <aside class="panel summary">
                <h3>Ringkasan pembayaran</h3>
                <div class="sum-row"><span class="muted">Subtotal</span><span>@rp($cart->subtotal)</span></div>
                <div class="sum-row"><span class="muted">Ongkir</span><span id="sum-ship">@rp($cart->shipping)</span></div>
                <div class="sum-row" id="sum-disc-row" style="{{ $cart->discount > 0 ? '' : 'display:none' }}"><span class="muted">Potongan kupon</span><span id="sum-disc" style="color:var(--green,#15803d)">− @rp($cart->discount)</span></div>
                <div class="sum-row total"><span>Total</span><span id="sum-total">@rp($cart->total)</span></div>

                <div style="margin-top:1rem">
                    @if($cart->coupon)
                        <div class="notice ok" style="margin:0 0 .5rem"><b>{{ $cart->coupon->code }}</b> · {{ $cart->coupon->title }}<br><span class="small">{{ $cart->coupon->benefit }}</span></div>
                        <button class="btn sm outline" type="submit" formaction="{{ route('checkout.coupon') }}" name="op" value="remove" formnovalidate>Lepas kupon</button>
                    @else
                        <label for="coupon" class="small muted">Punya kode kupon?</label>
                        <div style="display:flex;gap:.4rem">
                            <input id="coupon" name="coupon" maxlength="30" placeholder="Masukkan kode" style="text-transform:uppercase" autocomplete="off">
                            <button class="btn sm" type="submit" formaction="{{ route('checkout.coupon') }}" name="op" value="apply" formnovalidate>Pakai</button>
                        </div>
                        @if($pickList->isNotEmpty())
                            <div class="small muted" style="margin-top:1rem">Atau pilih kupon yang tersedia</div>
                            <div class="coupon-pick">
                                @foreach($pickList as $pc)
                                    @include('coupons._ticket', ['c' => $pc, 'mode' => 'apply', 'note' => $pc->pick_note])
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

                <ul class="pm-trust">
                    <li><x-icon name="shield" :size="16" /> Dana aman: ditahan Lokaloka sampai pesanan Anda terima</li>
                    <li><x-icon name="check" :size="16" /> Pembayaran online terkonfirmasi otomatis</li>
                </ul>

                <button class="btn lg block" id="place-btn" type="submit" style="margin-top:1rem" @disabled(! $cart->ok || collect($methods)->every(fn ($m) => ! $m['ok']))><span id="place-label">Buat pesanan</span> · <span id="place-total">@rp($cart->total)</span></button>
            </aside>
        </div>
    </form>
</div>

<script>
(function () {
    var quotes = @json($quotes);
    var subtotal = {{ (int) $cart->subtotal }};
    var coupon = @json($couponJs);
    var rp = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };

    function curService() { var r = document.querySelector('input[name=service]:checked'); return r ? r.value : 'reguler'; }
    function etaOf(q) { var k = Object.keys(q.shops)[0]; return k ? q.shops[k].eta : ''; }
    function apply() {
        var ar = document.querySelector('input[name=address_id]:checked'); if (!ar) return;
        var all = quotes[ar.value]; if (!all) return;
        var svc = curService();
        // Harga & ketersediaan tiap layanan
        Object.keys(all).forEach(function (k) {
            var p = document.querySelector('[data-svc-price="' + k + '"]');
            var e = document.querySelector('[data-svc-eta="' + k + '"]');
            var row = document.querySelector('[data-svc="' + k + '"]');
            var radio = row ? row.querySelector('input') : null;
            if (p) p.textContent = all[k].available ? (all[k].shipping === 0 ? 'Gratis' : rp(all[k].shipping)) : 'Tidak tersedia';
            if (e) e.textContent = all[k].available ? '· ' + etaOf(all[k]) : '';
            if (radio) radio.disabled = !all[k].available;
            if (row) row.classList.toggle('off', !all[k].available);
        });
        if (!all[svc].available) {
            var fb = document.querySelector('input[name=service][value=reguler]'); if (fb) fb.checked = true; svc = 'reguler';
        }
        var q = all[svc];
        Object.keys(q.shops).forEach(function (shopId) {
            var s = q.shops[shopId];
            var c = document.querySelector('[data-ship-cost="' + shopId + '"]');
            var n = document.querySelector('[data-ship-note="' + shopId + '"]');
            var d = document.querySelector('[data-ship-detail="' + shopId + '"]');
            if (c) c.textContent = s.cost === 0 ? 'Gratis' : rp(s.cost);
            if (n) n.textContent = s.note + ' · ' + s.eta;
            if (d) {
                var t = ['Dasar ' + rp(s.parts.base)];
                if (s.parts.weight > 0) t.push('berat ' + s.kg + ' kg +' + rp(s.parts.weight));
                if (Math.abs(s.parts.service) >= 500) t.push('layanan ' + (s.parts.service > 0 ? '+' : '−') + rp(Math.abs(s.parts.service)));
                if (s.parts.free > 0) t.push('gratis ongkir −' + rp(s.parts.free));
                d.textContent = t.join(' · ');
            }
        });
        // Potongan kupon dihitung ulang mengikuti ongkir terpilih
        var disc = 0;
        if (coupon) {
            var remain = coupon.cap === null ? Infinity : coupon.cap;
            Object.keys(q.shops).forEach(function (shopId) {
                var d = 0;
                if (coupon.shops.indexOf(Number(shopId)) !== -1) {
                    if (coupon.type === 'free_shipping') { d = Math.min(q.shops[shopId].cost, remain); remain -= d; }
                    else { d = coupon.product[shopId] || 0; }
                }
                disc += d;
                var el = document.querySelector('[data-disc="' + shopId + '"]');
                var row = document.querySelector('[data-disc-row="' + shopId + '"]');
                if (el) el.textContent = '− ' + rp(d);
                if (row) row.style.display = d > 0 ? '' : 'none';
            });
            document.getElementById('sum-disc').textContent = '− ' + rp(disc);
            document.getElementById('sum-disc-row').style.display = disc > 0 ? '' : 'none';
        }
        document.getElementById('sum-ship').textContent = q.shipping === 0 ? 'Gratis' : rp(q.shipping);
        document.getElementById('sum-total').textContent = rp(subtotal + q.shipping - disc);
        document.getElementById('place-total').textContent = rp(subtotal + q.shipping - disc);
    }
    function toggleChannel() {
        var m = document.querySelector('input[name=method]:checked');
        document.getElementById('channel-box').style.display = (m && m.value === 'gateway') ? 'block' : 'none';
        document.getElementById('place-label').textContent = (m && m.value === 'gateway') ? 'Bayar sekarang' : 'Buat pesanan';
    }
    document.querySelectorAll('input[name=address_id], input[name=service]').forEach(function (r) {
        r.addEventListener('change', apply);
    });
    document.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', toggleChannel); });
    apply();
    toggleChannel();
})();
</script>
@endsection
