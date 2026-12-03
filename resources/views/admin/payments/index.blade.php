@extends('layouts.panel')
@section('title', 'Pembayaran')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Transaksi</span><h1>Pembayaran online</h1>
        <span class="muted small">Total diterima: <b style="color:var(--ink)">@rp($paidTotal)</b> · Pesanan: online {{ $methodCounts['gateway'] ?? 0 }}, transfer manual {{ $methodCounts['bank_transfer'] ?? 0 }}, COD {{ $methodCounts['cod'] ?? 0 }}</span></div>
</div>

@if($refunds->isNotEmpty())
    <section class="panel" style="margin-bottom:1.4rem;border-color:#FCA5A5">
        <h3 style="color:#991B1B">Perlu refund ({{ $refunds->count() }})</h3>
        <p class="muted small">Pesanan online sudah dibayar tetapi dibatalkan. Kembalikan dana lewat dashboard Midtrans (Transactions → pilih transaksi → Refund), lalu tandai selesai di sini.</p>
        <div class="table-wrap" style="border:0"><table>
            <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Toko</th><th>Nilai</th><th></th></tr></thead>
            <tbody>
            @foreach($refunds as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o->code) }}" style="font-weight:600;color:var(--primary)">{{ $o->code }}</a><br><span class="muted small">{{ $o->cancel_reason }}</span></td>
                    <td class="small">{{ $o->user->name }}<br><span class="muted">{{ $o->user->email }}</span></td>
                    <td class="small">{{ $o->shop->name }}</td>
                    <td>@rp($o->total)</td>
                    <td><form method="POST" action="{{ route('admin.payments.refund', $o->code) }}" onsubmit="return confirm('Sudah direfund di Midtrans?')">@csrf<button class="btn outline sm" type="submit"><x-icon name="check" :size="14" /> Refund selesai</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </section>
@endif

<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ ! $status ? 'active' : '' }}" href="{{ route('admin.payments.index', array_filter(['q' => $search])) }}">Semua ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Payment::STATUS as $k => $l)
        <a class="chip {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.payments.index', array_filter(['status' => $k, 'q' => $search])) }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
</div>

<form class="filter-row" method="GET" action="{{ route('admin.payments.index') }}">
    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode pembayaran atau pembeli…" aria-label="Cari">
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($payments->isEmpty())
    <div class="empty">Belum ada pembayaran online.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Pembeli</th><th>Nilai</th><th>Metode</th><th>Status</th><th>Waktu</th></tr></thead>
            <tbody>
            @foreach($payments as $p)
                <tr>
                    <td><b style="color:var(--ink)">{{ $p->code }}</b></td>
                    <td class="small">{{ $p->user->name }}</td>
                    <td>@rp($p->amount)</td>
                    <td class="small">{{ $p->payment_type ? str_replace('_', ' ', $p->payment_type) : '-' }}</td>
                    <td><span class="badge {{ $p->status_class }}">{{ $p->status_label }}</span></td>
                    <td class="small">{{ ($p->paid_at ?? $p->created_at)->translatedFormat('d M Y, H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
@endif
@endsection
