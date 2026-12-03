@extends('layouts.panel')
@section('title', 'Pencairan dana')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Transaksi</span><h1>Pencairan dana penjual</h1>
    <span class="muted small">Transfer manual ke rekening toko lewat bank/aplikasi Anda, lalu tandai di sini beserta nomor referensinya.</span></div>
    <a class="btn outline sm" href="{{ route('admin.payouts.export') }}"><x-icon name="upload" :size="15" /> Ekspor CSV (yang diajukan)</a></div>

<div class="chips" style="margin-bottom:1rem">
    @foreach(\App\Models\Payout::STATUS as $k => $l)
        <a class="chip {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.payouts.index', ['status' => $k]) }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
</div>

@if($payouts->isEmpty())
    <div class="empty">Tidak ada pengajuan pada status ini.</div>
@else
    @foreach($payouts as $p)
        <section class="panel" style="margin-bottom:1rem">
            <div class="section-head" style="margin-bottom:.6rem">
                <div><b style="color:var(--ink);font-size:1.05rem">{{ $p->shop->name }}</b> <span class="muted small">· {{ $p->code }} · {{ $p->created_at->translatedFormat('d M Y, H:i') }}</span></div>
                <span class="badge {{ $p->status_class }}">{{ $p->status_label }}</span>
            </div>
            <dl class="kv" style="margin-bottom:.8rem">
                <dt>Jumlah</dt><dd style="font-size:1.15rem;font-weight:800">@rp($p->amount)</dd>
                <dt>Rekening</dt><dd>{{ $p->bank_name }} · <b>{{ $p->bank_account }}</b> a.n. {{ $p->bank_holder }}</dd>
                @if($p->reference)<dt>Ref. transfer</dt><dd><b>{{ $p->reference }}</b></dd>@endif
                @if($p->admin_note)<dt>Catatan</dt><dd>{{ $p->admin_note }}</dd>@endif
            </dl>
            <details style="margin-bottom:.8rem"><summary class="small" style="cursor:pointer">Rincian {{ $p->orders->count() }} pesanan</summary>
                <div class="table-wrap"><table class="ledger"><thead><tr><th>Pesanan</th><th>Total</th><th>Komisi</th><th>Bersih</th></tr></thead><tbody>
                @foreach($p->orders as $o)<tr><td><a href="{{ route('admin.orders.show', $o->code) }}">{{ $o->code }}</a></td><td>@rp($o->total)</td><td>@rp($o->commission_amount)</td><td>@rp($o->seller_net)</td></tr>@endforeach
                </tbody></table></div>
            </details>
            @if($p->status === 'requested')
                <div class="actions" style="flex-wrap:wrap;align-items:flex-start">
                    <form method="POST" action="{{ route('admin.payouts.pay', $p->id) }}" class="inline-reject" style="align-items:center" onsubmit="return confirm('Sudah ditransfer ke rekening toko?')">@csrf
                        <input type="text" name="reference" placeholder="No. referensi transfer bank" required maxlength="120">
                        <input type="text" name="admin_note" placeholder="Catatan (opsional)" maxlength="300">
                        <button class="btn sm" type="submit"><x-icon name="check" :size="14" /> Sudah ditransfer</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payouts.reject', $p->id) }}" class="inline-reject" style="align-items:center">@csrf
                        <input type="text" name="admin_note" placeholder="Alasan menolak" required maxlength="300">
                        <button class="btn danger sm" type="submit">Tolak</button>
                    </form>
                </div>
            @endif
        </section>
    @endforeach
    {{ $payouts->links() }}
@endif
@endsection
