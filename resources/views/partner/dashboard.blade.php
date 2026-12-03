@extends('layouts.panel')
@section('title', 'Dashboard')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">{{ $partner->type_label }}</span>
        <h1>{{ $shop?->name ?? $partner->business_name }}</h1>
    </div>
    <span class="badge {{ $partner->status }}">{{ $partner->status_label }}</span>
</div>

@if($partner->status === 'pending')
    <div class="notice" style="margin-bottom:1.2rem">
        <x-icon name="clock" :size="18" />
        <span><b>Data Anda sedang ditinjau tim Lokaloka.</b> Selagi menunggu, lengkapi profil toko. Fitur penjualan aktif setelah akun disetujui.</span>
    </div>
@elseif($partner->status === 'rejected')
    <div class="notice bad" style="margin-bottom:1.2rem">
        <x-icon name="x" :size="18" />
        <span><b>Pendaftaran belum dapat disetujui.</b> {{ $partner->review_note ?: 'Silakan hubungi tim Lokaloka untuk informasi lebih lanjut.' }}</span>
    </div>
@elseif($partner->status === 'suspended')
    <div class="notice bad" style="margin-bottom:1.2rem">
        <x-icon name="shield" :size="18" />
        <span><b>Akun mitra Anda sedang ditangguhkan.</b> Toko disembunyikan dari katalog dan fitur penjualan dinonaktifkan sementara. {{ $partner->review_note }} Hubungi admin Lokaloka untuk bantuan.</span>
    </div>
@endif

@if($shop && $stats)
    @if($partner->isApproved())
        <div class="todo-grid">
            <a class="todo {{ $stats['unpaid'] > 0 ? 'hot' : '' }}" href="{{ route('partner.orders.index', ['status' => 'pending_payment']) }}">
                <x-icon name="clock" :size="26" /><div><b>{{ $stats['unpaid'] }}</b><span>Menunggu pembayaran</span></div>
            </a>
            <a class="todo {{ $stats['to_ship'] > 0 ? 'hot' : '' }}" href="{{ route('partner.orders.index', ['status' => 'processing']) }}">
                <x-icon name="package" :size="26" /><div><b>{{ $stats['to_ship'] }}</b><span>Siap dikemas dan dikirim</span></div>
            </a>
            <a class="todo" href="{{ route('partner.payouts.index') }}">
                <x-icon name="wallet" :size="26" /><div><b style="font-size:1.1rem">@rp($stats['balance'])</b><span>Saldo tersedia untuk dicairkan</span></div>
            </a>
            <a class="todo {{ $stats['complaints'] > 0 ? 'hot' : '' }}" href="{{ route('partner.complaints.index') }}">
                <x-icon name="shield" :size="26" /><div><b>{{ $stats['complaints'] }}</b><span>Komplain perlu ditanggapi</span></div>
            </a>
        </div>

        <div class="stat-grid">
            <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.25rem">@rp($stats['revenue_month'])</b><span>Pendapatan bulan ini</span></div></div>
            <div class="panel stat"><span class="ico"><x-icon name="package" :size="22" /></span><div><b>{{ $stats['products_active'] }}<small style="font-size:.9rem;color:var(--muted)"> / {{ $stats['products_total'] }}</small></b><span>Produk aktif</span></div></div>
            <div class="panel stat"><span class="ico"><x-icon name="star" :size="22" /></span><div><b>{{ $stats['reviews'] ? number_format($stats['rating'], 1) : '-' }}</b><span>Rating ({{ $stats['reviews'] }} ulasan)</span></div></div>
            <div class="panel stat"><span class="ico"><x-icon name="layers" :size="22" /></span><div><b>{{ $lowStock->count() }}</b><span>Stok menipis (≤ 5)</span></div></div>
        </div>
    @endif

    <div class="two-col">
        <div>
            @if($partner->isApproved())
                <section class="panel" style="margin-bottom:1.2rem">
                    <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Pesanan terbaru</h3>
                        <a class="link-more" href="{{ route('partner.orders.index') }}">Semua pesanan <x-icon name="arrow" :size="15" /></a></div>
                    @if($recent->isEmpty())
                        <p class="muted" style="margin:0">Belum ada pesanan masuk.</p>
                    @else
                        <div class="table-wrap" style="border:0">
                            <table>
                                <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach($recent as $o)
                                    <tr>
                                        <td><a href="{{ route('partner.orders.show', $o->code) }}" style="font-weight:600;color:var(--primary)">{{ $o->code }}</a><br><span class="muted small">{{ $o->created_at->diffForHumans() }}</span></td>
                                        <td>{{ $o->user->name }}</td>
                                        <td>@rp($o->total)</td>
                                        <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                @if($lowStock->isNotEmpty())
                    <section class="panel">
                        <h3>Stok menipis</h3>
                        <div class="table-wrap" style="border:0">
                            <table><tbody>
                            @foreach($lowStock as $p)
                                <tr>
                                    <td><b style="color:var(--ink)">{{ $p->name }}</b></td>
                                    <td><span class="badge {{ $p->stock < 1 ? 'rejected' : 'pending' }}">Sisa {{ $p->stock }} {{ $p->unit }}</span></td>
                                    <td class="text-right"><a class="btn outline sm" href="{{ route('partner.products.edit', $p->id) }}">Ubah stok</a></td>
                                </tr>
                            @endforeach
                            </tbody></table>
                        </div>
                    </section>
                @endif
            @endif
        </div>

        @php $done = collect($checklist)->filter(fn ($c) => $c[1])->count(); @endphp
        @if($done < count($checklist))
        <section class="panel">
            <h3>Kelengkapan toko</h3>
            <div class="progress"><i style="width:{{ (int) round($done / max(1, count($checklist)) * 100) }}%"></i></div>
            <ul class="check-list">
                @foreach($checklist as [$label, $ok])
                    <li class="{{ $ok ? 'done' : '' }}"><span class="dot"><x-icon :name="$ok ? 'check' : 'plus'" :size="13" /></span> {{ $label }}</li>
                @endforeach
            </ul>
            <a class="btn block" style="margin-top:1.2rem" href="{{ route('partner.shop.edit') }}"><x-icon name="edit" :size="16" /> Lengkapi profil toko</a>
        </section>
        @endif
    </div>
@else
    @if($b2b)
        <div class="todo-grid">
            @foreach($b2b as [$icon, $label, $value, $route])
                <a class="todo {{ '' }}" href="{{ route($route) }}">
                    <x-icon :name="$icon" :size="26" /><div><b>{{ $value }}</b><span>{{ $label }}</span></div>
                </a>
            @endforeach
        </div>
    @endif
    <section class="panel">
        <h3>Profil usaha</h3>
        <p class="muted">@if($partner->isApproved())Gunakan menu di samping untuk mengelola kegiatan kemitraan Anda.@else Fitur kemitraan aktif setelah akun disetujui admin. Selagi menunggu, lengkapi profil usaha Anda.@endif</p>
        <a class="btn" href="{{ route('partner.profile') }}"><x-icon name="edit" :size="16" /> Lengkapi profil usaha</a>
    </section>
@endif
@endsection
