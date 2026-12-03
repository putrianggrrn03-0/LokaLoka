@extends('layouts.app')
@section('title', 'Mitra Logistik')
@section('description', 'Direktori mitra logistik yang melayani pengiriman produk lokal di jaringan Lokaloka.')

@section('content')
<div class="container" style="padding:1.5rem 0 3rem">
    <x-back :href="route('home')" label="Beranda" />
    <h1>Mitra logistik</h1>
    <p class="muted">Daftar layanan pengiriman dari mitra logistik Lokaloka yang sudah diverifikasi. Hubungi mitra langsung untuk pengiriman antar-kota.</p>

    <form class="filter-row" method="GET" action="{{ route('logistics.directory') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari wilayah tujuan, mis. Medan…" aria-label="Cari">
        <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
    </form>

    @forelse($services as $s)
        <section class="panel" style="margin-bottom:1rem">
            <div class="section-head" style="margin-bottom:.4rem">
                <div><b style="color:var(--ink);font-size:1.05rem">{{ $s->partner->business_name }}</b> <span class="muted small">· {{ $s->name }}</span></div>
                <span class="badge info"><x-icon name="truck" :size="13" /> {{ $s->eta_min }}–{{ $s->eta_max }} hari</span>
            </div>
            <p class="muted small" style="margin:0 0 .5rem">{{ $s->partner->city }}@if($s->coverage) · Jangkauan: {{ $s->coverage }}@endif</p>
            @if($s->description)<p style="margin:0 0 .5rem">{{ $s->description }}</p>@endif
            <p style="margin:0"><b style="color:var(--ink)">@rp($s->price_per_kg)</b> per kg <span class="muted small">· minimum @rp($s->min_charge)</span> <span class="muted small">· kontak {{ $s->partner->contact_phone }}</span></p>
        </section>
    @empty
        <div class="empty">Belum ada layanan logistik terdaftar.</div>
    @endforelse
    {{ $services->links() }}
</div>
@endsection
