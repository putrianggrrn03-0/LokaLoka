@extends('layouts.app')
@section('title', 'Simulasi pembayaran')

@section('content')
@php
    $ch = $payment->channel;
    $va = '8077'.str_pad((string) (abs(crc32($payment->code)) % 10000000000), 10, '0', STR_PAD_LEFT);
    $seed = abs(crc32($payment->code));
    $cells = [];
    for ($y = 0; $y < 21; $y++) { for ($x = 0; $x < 21; $x++) {
        $finder = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
        if ($finder) { $ex = $x > 13 ? $x - 14 : $x; $ey = $y > 13 ? $y - 14 : $y; $on = in_array(max(abs($ex - 3), abs($ey - 3)), [3, 1], true) || ($ex === 3 && $ey === 3) ? max(abs($ex - 3), abs($ey - 3)) !== 2 : false; }
        else { $on = (($seed >> (($x * 7 + $y * 13) % 31)) & 1) ^ (($x * $y + $x) % 3 === 0 ? 1 : 0); }
        if ($on) { $cells[] = [$x, $y]; }
    } }
@endphp
<div class="container page-pad" style="max-width:640px">
    <div class="notice" style="margin-bottom:1rem;border-color:#FCD34D"><x-icon name="shield" :size="18" /><span><b>MODE UJI COBA.</b> Ini halaman pembayaran simulasi. Tidak ada uang sungguhan yang bergerak. Untuk pembayaran asli, pengelola mengisi kunci Midtrans.</span></div>

    <section class="panel">
        <h1 style="font-size:1.4rem;margin:0 0 .3rem">Selesaikan pembayaran</h1>
        <p class="muted small" style="margin:0 0 1rem">{{ $orders->pluck('code')->implode(', ') }}</p>
        <div class="sum-row total"><span>Total bayar</span><span>@rp($payment->amount)</span></div>

        <form method="POST" action="{{ route('payments.sim.pay', $payment->code) }}" style="margin-top:1.2rem">
            @csrf
            <div class="field">
                <label>Pilih cara bayar</label>
                <div style="display:grid;gap:.5rem">
                    @if(in_array($ch, ['all', 'qris']))
                        <label class="pay-opt"><input type="radio" name="via" value="qris" checked> <b>QRIS</b> <span class="muted small">scan dengan e-wallet / m-banking apa pun</span></label>
                    @endif
                    @if(in_array($ch, ['all', 'va']))
                        <label class="pay-opt"><input type="radio" name="via" value="bank_transfer" @checked($ch === 'va')> <b>Virtual Account</b> <span class="muted small">BCA / BNI / BRI / Mandiri</span></label>
                    @endif
                    @if(in_array($ch, ['all', 'ewallet']))
                        <label class="pay-opt"><input type="radio" name="via" value="gopay" @checked($ch === 'ewallet')> <b>GoPay</b></label>
                        <label class="pay-opt"><input type="radio" name="via" value="shopeepay"> <b>ShopeePay</b></label>
                    @endif
                </div>
            </div>

            <div class="panel" style="background:var(--bg-soft,#f9fafb);display:grid;grid-template-columns:auto 1fr;gap:1.2rem;align-items:center">
                <svg viewBox="0 0 21 21" width="120" height="120" role="img" aria-label="Contoh kode QR (bukan QR sungguhan)" style="background:#fff;border:1px solid #e5e7eb;padding:4px;border-radius:6px">
                    @foreach($cells as [$x, $y])<rect x="{{ $x }}" y="{{ $y }}" width="1" height="1" fill="#111827"/>@endforeach
                </svg>
                <div class="small">
                    <div class="muted">Contoh nomor Virtual Account</div>
                    <b style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:1.05rem">{{ $va }}</b>
                    <div class="muted" style="margin-top:.4rem">QR dan nomor ini hanya contoh tampilan.</div>
                </div>
            </div>

            <div class="actions" style="margin-top:1.2rem;flex-wrap:wrap">
                <button class="btn lg" type="submit" name="result" value="success"><x-icon name="check" :size="18" /> Simulasikan: bayar berhasil</button>
                <button class="btn outline" type="submit" name="result" value="fail">Simulasikan: gagal</button>
                <a class="btn outline" href="{{ route('orders.show', $order->code) }}">Kembali ke pesanan</a>
            </div>
        </form>
    </section>
</div>
@endsection
