@extends('layouts.panel')
@section('title', 'Pendapatan & Pencairan')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Keuangan</span><h1>Pendapatan &amp; pencairan</h1></div></div>

<div class="stat-grid">
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.25rem">@rp($available)</b><span>Saldo tersedia</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="clock" :size="22" /></span><div><b style="font-size:1.25rem">@rp($inProcess)</b><span>Dalam proses (pesanan belum selesai)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b style="font-size:1.25rem">@rp($requested)</b><span>Menunggu transfer admin</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="check" :size="22" /></span><div><b style="font-size:1.25rem">@rp($withdrawn)</b><span>Sudah dicairkan</span></div></div>
</div>

<div class="two-col">
    <section class="panel">
        <h3>Ajukan pencairan</h3>
        <p class="muted small">Pendapatan berasal dari <b>ongkir</b> paket pesanan <b>bayar online</b> yang Anda antar, dikurangi potongan platform {{ rtrim(rtrim(number_format($rate, 2, ',', ''), '0'), ',') }}%. Saldo tersedia setelah pesanan selesai (pembeli menekan "Pesanan diterima" atau otomatis). Paket COD dan transfer manual tidak masuk saldo.</p>

        @if($partner->hasBankInfo())
            <dl class="kv" style="margin:.8rem 0"><dt>Rekening tujuan</dt><dd>{{ $partner->bank_name }} · {{ $partner->bank_account }} a.n. {{ $partner->bank_holder }}</dd></dl>
            <form id="payout-form" method="POST" action="{{ route('partner.earnings.store') }}">@csrf
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
                    <button class="btn" type="submit" name="mode" value="all" @disabled($available < $min) onclick="return confirm('Ajukan pencairan seluruh saldo tersedia?')"><x-icon name="wallet" :size="16" /> Cairkan semua @rp($available)</button>
                    <button class="btn outline" type="submit" name="mode" value="selected" id="pick-btn" disabled onclick="return confirm('Ajukan pencairan untuk paket yang dicentang?')">Cairkan yang dipilih <span id="pick-sum"></span></button>
                </div>
                <div class="muted small" style="margin-top:.5rem">Minimal pencairan @rp($min). Untuk mencairkan sebagian, centang paket di tabel "Rincian pendapatan" di bawah.</div>
            </form>
        @endif

        <details @if(! $partner->hasBankInfo()) open @endif style="margin-top:1rem">
            <summary class="small" style="cursor:pointer;font-weight:600">{{ $partner->hasBankInfo() ? 'Ubah rekening pencairan' : 'Isi rekening pencairan (wajib)' }}</summary>
            <form method="POST" action="{{ route('partner.earnings.bank') }}" style="margin-top:.8rem">@csrf
                <div class="field"><label for="bank_name">Nama bank</label><input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $partner->bank_name) }}" placeholder="BCA, BRI, Mandiri, ..." required maxlength="60"></div>
                <div class="field"><label for="bank_account">Nomor rekening</label><input id="bank_account" type="text" name="bank_account" value="{{ old('bank_account', $partner->bank_account) }}" inputmode="numeric" required></div>
                <div class="field"><label for="bank_holder">Atas nama</label><input id="bank_holder" type="text" name="bank_holder" value="{{ old('bank_holder', $partner->bank_holder) }}" required maxlength="100"></div>
                <button class="btn outline sm" type="submit">Simpan rekening</button>
            </form>
        </details>
    </section>

    <section class="panel">
        <h3>Riwayat pencairan</h3>
        @forelse($payouts as $p)
            <a class="mini-row" href="{{ route('partner.earnings.show', $p->id) }}">
                <div><b>@rp($p->amount)</b><span>{{ $p->code }} · {{ $p->created_at->translatedFormat('d M Y') }}@if($p->admin_note) · {{ $p->admin_note }}@endif</span></div>
                <span class="badge {{ $p->status_class }}">{{ $p->status_label }}</span>
            </a>
        @empty
            <p class="muted" style="margin:0">Belum ada pencairan.</p>
        @endforelse
        {{ $payouts->links() }}
    </section>
</div>

<section class="panel" style="margin-top:1.2rem">
    <h3>Rincian pendapatan per paket <small class="muted">(pesanan bayar online)</small></h3>
    @if($ledger->isEmpty())
        <p class="muted" style="margin:0">Belum ada pendapatan. Setiap paket pesanan bayar online yang Anda antar akan tercatat di sini.</p>
    @else
        <div class="table-wrap">
            <table class="ledger">
                <thead><tr><th style="width:34px"></th><th>Pesanan</th><th>Dikirim</th><th>Ongkir</th><th>Potongan</th><th>Pendapatan Anda</th><th>Status saldo</th></tr></thead>
                <tbody>
                @foreach($ledger as $o)
                    @php $free = ! $o->courierPayout && $o->status === 'completed' && ! $o->refund_status; @endphp
                    <tr>
                        <td>@if($free && $partner->hasBankInfo())<input type="checkbox" class="pick" form="payout-form" name="orders[]" value="{{ $o->id }}" data-net="{{ $o->courier_net }}" aria-label="Pilih {{ $o->code }}">@endif</td>
                        <td>{{ $o->code }}</td>
                        <td>{{ $o->shipped_at?->translatedFormat('d M, H:i') }}</td>
                        <td>@rp($o->courier_fee)</td>
                        <td>− @rp($o->courier_commission)</td>
                        <td><b>@rp($o->courier_net)</b></td>
                        <td>
                            @if($o->courierPayout)<span class="badge {{ $o->courierPayout->status_class }}">{{ $o->courierPayout->status === 'paid' ? 'Sudah dicairkan' : 'Dalam pencairan' }} · {{ $o->courierPayout->code }}</span>
                            @elseif($o->refund_status)<span class="badge rejected">Ditahan (pesanan bermasalah)</span>
                            @elseif($o->status === 'completed')<span class="badge approved">Tersedia</span>
                            @else<span class="badge pending">Ditahan sampai pesanan selesai</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@push('scripts')
@once
<script>
(function () {
    var boxes = document.querySelectorAll('.pick'), btn = document.getElementById('pick-btn'), sum = document.getElementById('pick-sum');
    var min = {{ (int) $min }};
    if (!btn) return;
    function upd() {
        var t = 0, n = 0;
        boxes.forEach(function (b) { if (b.checked) { t += parseInt(b.dataset.net, 10) || 0; n++; } });
        btn.disabled = n === 0 || t < min;
        sum.textContent = n ? '(' + n + ' paket · Rp ' + t.toLocaleString('id-ID') + (t < min ? ' — kurang dari minimal' : '') + ')' : '';
    }
    boxes.forEach(function (b) { b.addEventListener('change', upd); });
    upd();
})();
</script>
@endonce
@endpush
@endsection
