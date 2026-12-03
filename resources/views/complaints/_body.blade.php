@php
    $order = $complaint->order;
    $orderUrl = match ($viewer) { 'buyer' => route('orders.show', $order->code), 'seller' => route('partner.orders.show', $order->code), default => route('admin.orders.show', $order->code) };
    $replyUrl = match ($viewer) { 'buyer' => route('complaints.reply', $complaint->code), 'seller' => route('partner.complaints.reply', $complaint->code), default => route('admin.complaints.reply', $complaint->code) };
@endphp
<x-back :href="$back" label="Kembali" />

<div class="main-head" style="margin-top:.6rem">
    <div><span class="eyebrow">Komplain</span><h1>{{ $complaint->code }}</h1></div>
    <span class="badge {{ $complaint->status_class }}">{{ $complaint->status_label }}</span>
</div>

<section class="panel" style="margin-bottom:1.2rem">
    <dl class="kv">
        <dt>Pesanan</dt><dd><a href="{{ $orderUrl }}">{{ $order->code }}</a> · @rp($order->total)</dd>
        <dt>Toko</dt><dd>{{ $complaint->shop->name }}</dd>
        @if($viewer !== 'buyer')<dt>Pembeli</dt><dd>{{ $complaint->user->name }}</dd>@endif
        <dt>Alasan</dt><dd><b>{{ $complaint->reason_label }}</b></dd>
        <dt>Diajukan</dt><dd>{{ $complaint->created_at->translatedFormat('d M Y, H:i') }}</dd>
    </dl>
    <p style="margin:.8rem 0 0;white-space:pre-line">{{ $complaint->description }}</p>
    @if($complaint->photo_url)
        <a href="{{ $complaint->photo_url }}" target="_blank" rel="noopener"><img src="{{ $complaint->photo_url }}" alt="Bukti komplain" style="margin-top:.8rem;max-width:280px;max-height:240px;border-radius:10px;border:1px solid var(--line,#e5e7eb)"></a>
    @endif
    @if(! $complaint->isActive() && $complaint->resolution_note)
        <div class="notice {{ $complaint->status === 'refunded' ? 'ok' : 'info' }}" style="margin:1rem 0 0"><x-icon name="check" :size="18" /><span><b>{{ $complaint->status_label }}</b>
            @if($complaint->resolved_by) oleh {{ ['seller' => 'penjual', 'admin' => 'admin', 'buyer' => 'pembeli'][$complaint->resolved_by] ?? '' }}@endif
            @if($complaint->resolved_at) · {{ $complaint->resolved_at->translatedFormat('d M Y, H:i') }}@endif.<br>{{ $complaint->resolution_note }}</span></div>
    @endif
</section>

<section class="panel" style="margin-bottom:1.2rem">
    <h3>Percakapan</h3>
    @forelse($complaint->messages as $m)
        <div style="padding:.7rem 0;border-top:1px solid var(--line,#eee)">
            <b style="color:var(--ink)">{{ $m->role_label }}</b> <span class="muted small">· {{ $m->created_at->translatedFormat('d M, H:i') }}</span>
            <p style="margin:.3rem 0 0;white-space:pre-line">{{ $m->body }}</p>
        </div>
    @empty
        <p class="muted" style="margin:0">Belum ada pesan. Tulis tanggapan di bawah.</p>
    @endforelse

    @if($complaint->isActive())
        <form method="POST" action="{{ $replyUrl }}" style="margin-top:1rem">@csrf
            <div class="field"><label for="body">Tulis pesan</label><textarea id="body" name="body" rows="3" maxlength="1500" required></textarea></div>
            @error('body')<div class="notice bad" style="margin-bottom:.6rem"><span>{{ $message }}</span></div>@enderror
            <button class="btn sm" type="submit">Kirim pesan</button>
        </form>
    @endif
</section>

@if($complaint->isActive())
    @if($viewer === 'buyer')
        <form method="POST" action="{{ route('complaints.withdraw', $complaint->code) }}" onsubmit="return confirm('Cabut komplain ini? Pesanan akan berjalan seperti biasa.')">@csrf
            <button class="btn outline" type="submit">Cabut komplain</button>
        </form>
    @elseif($viewer === 'seller')
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Tanggapan Anda</h3>
            <p class="muted small">Setujui bila keluhan benar: pesanan dibatalkan dan dana dikembalikan ke pembeli. Sanggah bila Anda tidak setuju: admin yang memutuskan.</p>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-start">
                <form method="POST" action="{{ route('partner.complaints.agree', $complaint->code) }}" onsubmit="return confirm('Setujui pengembalian dana? Pesanan akan dibatalkan.')">@csrf
                    <button class="btn" type="submit"><x-icon name="check" :size="15" /> Setujui pengembalian dana</button>
                </form>
            </div>
            @if($complaint->status === 'open')
                <form method="POST" action="{{ route('partner.complaints.dispute', $complaint->code) }}" style="margin-top:1rem">@csrf
                    <div class="field"><label for="dispute">Alasan sanggahan</label><textarea id="dispute" name="body" rows="3" maxlength="1500" required placeholder="Jelaskan kenapa Anda tidak setuju, sertakan bukti pengiriman bila ada."></textarea></div>
                    <button class="btn danger" type="submit">Sanggah, minta admin memutuskan</button>
                </form>
            @endif
        </section>
    @else
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Keputusan admin</h3>
            <p class="muted small">Setujui: pesanan dibatalkan dan masuk daftar refund (Pembayaran). Tolak: pesanan berjalan seperti biasa dan pembeli bisa menekan "Pesanan diterima". Alasan akan dibaca pembeli dan penjual.</p>
            <form method="POST" action="{{ route('admin.complaints.resolve', $complaint->code) }}" onsubmit="return confirm('Simpan keputusan ini? Tidak bisa diubah.')">@csrf
                <div class="field"><label for="decision">Keputusan</label>
                    <select id="decision" name="decision" required>
                        <option value="">Pilih keputusan</option>
                        <option value="refund">Setujui: kembalikan dana pembeli</option>
                        <option value="reject">Tolak komplain</option>
                    </select>
                </div>
                <div class="field"><label for="note">Alasan keputusan</label><textarea id="note" name="note" rows="3" maxlength="1000" required></textarea></div>
                @error('note')<div class="notice bad" style="margin-bottom:.6rem"><span>{{ $message }}</span></div>@enderror
                <button class="btn" type="submit">Simpan keputusan</button>
            </form>
        </section>
    @endif
@endif
