@extends('layouts.panel')
@section('title', 'Panel Admin')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Panel Admin</span>
        <h1>Ringkasan platform</h1>
    </div>
    <a class="btn outline sm" href="{{ route('admin.report') }}"><x-icon name="chart" :size="15" /> Laporan lengkap</a>
</div>

<div class="todo-grid">
    <a class="todo {{ $stats['partners_pending'] > 0 ? 'hot' : '' }}" href="{{ route('admin.partners.index', ['status' => 'pending']) }}">
        <x-icon name="briefcase" :size="26" /><div><b>{{ $stats['partners_pending'] }}</b><span>Mitra menunggu verifikasi</span></div>
    </a>
    <a class="todo {{ $stats['orders_awaiting'] > 0 ? 'hot' : '' }}" href="{{ route('admin.orders.index', ['status' => 'awaiting_confirmation']) }}">
        <x-icon name="wallet" :size="26" /><div><b>{{ $stats['orders_awaiting'] }}</b><span>Pesanan menunggu konfirmasi bayar</span></div>
    </a>
    <a class="todo" href="{{ route('admin.buyers.index', ['status' => 'diblokir']) }}">
        <x-icon name="shield" :size="26" /><div><b>{{ $stats['buyers_blocked'] }}</b><span>Pembeli dinonaktifkan</span></div>
    </a>
</div>

<div class="stat-grid">
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.25rem">@rp($stats['gmv_month'])</b><span>Transaksi selesai bulan ini</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="users" :size="22" /></span><div><b>{{ $stats['buyers'] }}</b><span>Pembeli (+{{ $stats['buyers_new'] }} minggu ini)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="store" :size="22" /></span><div><b>{{ $stats['partners_approved'] }}</b><span>Mitra aktif @if($stats['partners_suspended'])· {{ $stats['partners_suspended'] }} ditangguhkan @endif</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="package" :size="22" /></span><div><b>{{ $stats['products'] }}</b><span>Produk @if($stats['products_hidden'])· {{ $stats['products_hidden'] }} disembunyikan @endif</span></div></div>
</div>

<div class="two-col">
    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Pesanan terbaru</h3>
                <a class="link-more" href="{{ route('admin.orders.index') }}">Semua pesanan <x-icon name="arrow" :size="15" /></a></div>
            @if($orders->isEmpty())
                <p class="muted" style="margin:0">Belum ada pesanan.</p>
            @else
                <div class="table-wrap" style="border:0">
                    <table>
                        <thead><tr><th>Pesanan</th><th>Toko</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($orders as $o)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $o->code) }}" style="font-weight:600;color:var(--primary)">{{ $o->code }}</a><br><span class="muted small">{{ $o->user->name }}</span></td>
                                <td>{{ $o->shop->name }}</td>
                                <td>@rp($o->total)</td>
                                <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Aktivitas admin terbaru</h3>
                <a class="link-more" href="{{ route('admin.logs') }}">Semua log <x-icon name="arrow" :size="15" /></a></div>
            @if($logs->isEmpty())
                <p class="muted" style="margin:0">Belum ada aktivitas tercatat.</p>
            @else
                <ul class="log-list">
                    @foreach($logs as $l)
                        <li><b>{{ $l->admin?->name ?? 'Admin' }}</b> {{ $l->description }}<small>{{ $l->created_at->diffForHumans() }}</small></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="panel">
        <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Perlu ditinjau</h3>
            <a class="link-more" href="{{ route('admin.partners.index') }}">Semua <x-icon name="arrow" :size="15" /></a></div>
        @if($pending->isEmpty())
            <p class="muted" style="margin:0">Tidak ada pendaftaran yang menunggu.</p>
        @else
            @foreach($pending as $p)
                <a class="mini-row" href="{{ route('admin.partners.show', $p->id) }}">
                    <div><b>{{ $p->business_name }}</b><span>{{ $p->type_label }} · {{ $p->city }}</span></div>
                    <small>{{ $p->created_at->diffForHumans() }}</small>
                </a>
            @endforeach
        @endif
    </section>
</div>
@endsection
