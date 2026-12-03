@php
    $monitoring = $me->isAdmin() && ! $conv->includes($me);
    $partner = $conv->counterpart($me->isAdmin() && $monitoring ? $conv->buyer : $me);
    $lastId = $messages->last()?->id ?? 0;
@endphp
<div class="main-head" style="margin-bottom:1rem">
    <div>
        <span class="eyebrow">{{ \App\Models\Conversation::KINDS[$conv->kind] ?? 'Chat' }}</span>
        <h1 style="font-size:1.5rem">{{ $monitoring ? $conv->buyer->display_name.' ↔ '.$conv->other->display_name : $partner->display_name }}</h1>
        <span class="muted small">{{ $conv->subject }}</span>
    </div>
    <div class="actions">
        @if($conv->order)
            @if($me->isAdmin())<a class="btn outline sm" href="{{ route('admin.orders.show', $conv->order->code) }}">Lihat pesanan</a>
            @elseif($me->role === 'buyer')<a class="btn outline sm" href="{{ route('orders.show', $conv->order->code) }}">Lihat pesanan</a>
            @elseif($me->role === 'seller')<a class="btn outline sm" href="{{ route('partner.orders.show', $conv->order->code) }}">Lihat pesanan</a>
            @elseif($me->role === 'logistics' && $conv->order->shipment)<a class="btn outline sm" href="{{ route('partner.shipments.show', $conv->order->shipment->id) }}">Lihat paket</a>@endif
        @endif
        @unless($me->isAdmin())<a class="btn outline sm" href="{{ route('help.create', array_filter(['pesanan' => $conv->order?->code])) }}">Laporkan kendala</a>@endunless
    </div>
</div>

@php
    $ord = $conv->order;
    $isLogistik = $conv->kind === 'logistik' && $ord;
    $asCourier = $isLogistik && $me->id === $conv->other_id;
    $asSeller = $isLogistik && $me->id === $conv->buyer_id;
    $cod = $isLogistik && $ord->isCod();
    if ($isLogistik) { $ord->loadMissing('shop.partner.user'); }
@endphp
@if($cod && ($asCourier || $asSeller || $monitoring))
    <section class="panel cod-card" style="margin-bottom:1rem;border-color:#FCD34D">
        <h3 style="margin-top:0"><x-icon name="wallet" :size="18" /> Setoran uang COD · {{ $ord->code }}</h3>
        <div class="two-col" style="gap:1rem">
            <div>
                <b class="small muted">REKENING PENJUAL</b>
                @if($ord->shop->hasBankInfo())
                    <dl class="kv" style="margin:.4rem 0 0">
                        <dt>Nama toko</dt><dd>{{ $ord->shop->name }}</dd>
                        <dt>Bank</dt><dd>{{ $ord->shop->bank_name }}</dd>
                        <dt>No. rekening</dt><dd><b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:1.05rem">{{ $ord->shop->bank_account }}</b></dd>
                        <dt>Atas nama</dt><dd>{{ $ord->shop->bank_holder }}</dd>
                        @if($ord->shop->partner->contact_phone)<dt>Kontak</dt><dd>{{ $ord->shop->partner->contact_phone }}</dd>@endif
                    </dl>
                @else
                    <p class="muted small" style="margin:.4rem 0 0">Penjual belum mengisi rekening bank di Profil toko. Minta penjual melengkapinya lewat chat ini.</p>
                @endif
            </div>
            <div>
                <b class="small muted">RINCIAN UANG</b>
                <dl class="kv" style="margin:.4rem 0 0">
                    <dt>Ditagih ke pembeli</dt><dd>@rp($ord->total)</dd>
                    <dt>Ongkir (hak kurir)</dt><dd>− @rp($ord->shipping_cost + $ord->shipping_subsidy)</dd>
                    <dt>Wajib disetor ke penjual</dt><dd><b style="font-size:1.1rem">@rp($ord->cod_remit_due)</b></dd>
                    <dt>Status</dt>
                    <dd>
                        @if($ord->cod_remit_confirmed_at)<span class="badge approved">Penjual sudah menerima</span>
                        @elseif($ord->cod_remitted_at)<span class="badge pending">Bukti transfer terkirim, menunggu konfirmasi penjual</span>
                        @else<span class="badge rejected">Belum disetor</span>@endif
                    </dd>
                </dl>
            </div>
        </div>

        @if($asCourier && $ord->status === 'shipped')
            <hr class="divider">
            <p class="small muted" style="margin:0 0 .6rem">Setelah menerima uang dari pembeli, transfer ke rekening di atas lalu kirim fotonya. Setelah paket diterima pembeli, kirim foto bukti penerimaan.</p>
            <div style="display:flex;gap:1rem;flex-wrap:wrap">
                @unless($ord->cod_remit_confirmed_at)
                    <form method="POST" action="{{ route('chat.cod.proof', $conv->id) }}" enctype="multipart/form-data" style="flex:1;min-width:240px">@csrf
                        <label class="small" style="font-weight:600">1. Foto bukti transfer ke penjual</label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required style="margin:.3rem 0">
                        <button class="btn sm" type="submit"><x-icon name="upload" :size="14" /> {{ $ord->cod_remitted_at ? 'Kirim ulang bukti transfer' : 'Kirim bukti transfer' }}</button>
                    </form>
                @endunless
                @if($ord->shipment && in_array($ord->shipment->status, ['picked_up', 'in_transit', 'out_for_delivery'], true))
                    <form method="POST" action="{{ route('chat.cod.received', $conv->id) }}" enctype="multipart/form-data" style="flex:1;min-width:240px" onsubmit="return confirm('Kirim bukti dan tandai paket sudah diterima pembeli?')">@csrf
                        <label class="small" style="font-weight:600">2. Foto bukti paket sudah diterima pembeli</label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required style="margin:.3rem 0">
                        <button class="btn outline sm" type="submit"><x-icon name="check" :size="14" /> Kirim bukti paket diterima</button>
                    </form>
                @endif
            </div>
        @elseif($asSeller && $ord->cod_remitted_at && ! $ord->cod_remit_confirmed_at)
            <hr class="divider">
            <form method="POST" action="{{ route('chat.cod.confirm', $conv->id) }}" onsubmit="return confirm('Uang COD sudah masuk ke rekening Anda?')">@csrf
                <button class="btn" type="submit"><x-icon name="check" :size="16" /> Uang sudah saya terima</button>
                <span class="muted small" style="margin-left:.5rem">Cek mutasi rekening Anda sebelum mengonfirmasi.</span>
            </form>
        @endif
    </section>
@elseif($isLogistik && $asSeller && $ord->shipment?->courierPartner)
    <div class="notice" style="margin-bottom:1rem"><x-icon name="truck" :size="18" /><span>Koordinasi dengan kurir <b>{{ $ord->shipment->courier_name }}</b> untuk pesanan {{ $ord->code }}: alamat jemput, waktu, atau kendala pengiriman. Anda juga bisa saling mengirim foto.</span></div>
@endif

@if($monitoring)
    <div class="notice" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span>Anda melihat percakapan ini sebagai admin. Balasan Anda tampil sebagai <b>Admin Lokaloka</b> kepada kedua pihak (mediasi).</span></div>
@endif

<div class="chat-box">
    <div class="chat-log" id="chat-log" data-poll="{{ route('chat.poll', $conv->id) }}" data-last="{{ $lastId }}">
        @forelse($messages as $m)
            <div class="msg {{ $m->is_admin ? 'admin' : ($m->user_id === $me->id ? 'me' : '') }}" data-id="{{ $m->id }}">
                @if($m->is_admin)<b class="who">Admin Lokaloka</b>@elseif($monitoring || $m->user_id !== $me->id)<b class="who">{{ $m->user->display_name }}</b>@endif
                @if($m->image_path)<a href="{{ route('chat.image', [$conv->id, $m->id], false) }}" target="_blank" rel="noopener"><img class="msg-img" src="{{ route('chat.image', [$conv->id, $m->id], false) }}" alt="Foto dalam chat" loading="lazy"></a>@endif
                @if($m->body !== '')<span class="txt">{{ $m->body }}</span>@endif
                <small>{{ $m->created_at?->translatedFormat('d M, H:i') }}</small>
            </div>
        @empty
            <p class="muted small center" id="chat-empty" style="margin:auto">Belum ada pesan. Sapa {{ $monitoring ? 'mereka' : $partner->display_name }} 👋</p>
        @endforelse
    </div>
    <form class="chat-form" id="chat-form" method="POST" action="{{ route('chat.send', $conv->id) }}" enctype="multipart/form-data">
        @csrf
        <label class="chat-attach" title="Kirim foto" aria-label="Kirim foto"><x-icon name="upload" :size="18" /><input type="file" name="image" id="chat-image" accept="image/jpeg,image/png,image/webp"></label>
        <textarea name="body" id="chat-body" maxlength="1000" placeholder="Tulis pesan… (tautan dan email diblokir demi keamanan)" aria-label="Pesan"></textarea>
        <button class="btn" type="submit">Kirim</button>
    </form>
    <div class="chat-file" id="chat-file" hidden><span id="chat-file-name"></span> <button type="button" id="chat-file-clear" class="btn outline sm">Batal</button></div>
</div>
<p class="muted small" style="margin:.7rem 0 0">Jangan membagikan kata sandi atau kode OTP. Pembayaran hanya melalui Lokaloka.</p>

@once
@push('scripts')
<script>
(function () {
    var log = document.getElementById('chat-log'), form = document.getElementById('chat-form'), body = document.getElementById('chat-body');
    var last = parseInt(log.dataset.last, 10) || 0, busy = false, sending = false;
    var fileInput = document.getElementById('chat-image'), fileBox = document.getElementById('chat-file'), fileName = document.getElementById('chat-file-name');
    function showFile() { if (fileInput.files.length) { fileName.textContent = 'Foto: ' + fileInput.files[0].name; fileBox.hidden = false; } else { fileBox.hidden = true; } }
    fileInput.addEventListener('change', showFile);
    document.getElementById('chat-file-clear').addEventListener('click', function () { fileInput.value = ''; showFile(); });
    function scroll() { log.scrollTop = log.scrollHeight; }
    function add(m) {
        if (log.querySelector('[data-id="' + m.id + '"]')) { return; }
        var e = document.getElementById('chat-empty'); if (e) { e.remove(); }
        var d = document.createElement('div');
        d.className = 'msg ' + (m.admin ? 'admin' : (m.mine ? 'me' : '')); d.dataset.id = m.id;
        if (m.admin || !m.mine) { var w = document.createElement('b'); w.className = 'who'; w.textContent = m.name; d.appendChild(w); }
        if (m.image) { var a = document.createElement('a'); a.href = m.image; a.target = '_blank'; a.rel = 'noopener'; var im = document.createElement('img'); im.className = 'msg-img'; im.src = m.image; im.alt = 'Foto dalam chat'; a.appendChild(im); d.appendChild(a); }
        if (m.body) { var t = document.createElement('span'); t.className = 'txt'; t.textContent = m.body; d.appendChild(t); }
        var s = document.createElement('small'); s.textContent = m.time; d.appendChild(s);
        log.appendChild(d); last = Math.max(last, m.id);
    }
    function poll() {
        if (busy || document.hidden) { return; }
        busy = true;
        fetch(log.dataset.poll + '?after=' + last, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (list) { var atEnd = log.scrollHeight - log.scrollTop - log.clientHeight < 80; list.forEach(add); if (list.length && atEnd) { scroll(); } })
            .catch(function () {}).finally(function () { busy = false; });
    }
    form.addEventListener('submit', function (e) {
        if (!window.fetch) { return; }
        e.preventDefault();
        var text = body.value.trim(); if ((!text && !fileInput.files.length) || sending) { e.preventDefault(); return; }
        sending = true;
        var btn = form.querySelector('button'); btn.disabled = true;
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (res.ok) { body.value = ''; fileInput.value = ''; showFile(); poll(); setTimeout(scroll, 300); }
                else { alert((res.j.errors && ((res.j.errors.body && res.j.errors.body[0]) || (res.j.errors.image && res.j.errors.image[0]))) || res.j.message || 'Pesan gagal dikirim.'); }
            })
            .catch(function () { form.submit(); }).finally(function () { sending = false; btn.disabled = false; body.focus(); });
    });
    body.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.submit(); } });
    scroll(); setInterval(poll, 5000);
})();
</script>
@endpush
@endonce
