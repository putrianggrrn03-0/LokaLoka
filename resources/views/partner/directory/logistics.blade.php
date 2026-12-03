@extends('layouts.panel')
@section('title', 'Mitra Logistik')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Jaringan</span><h1>Mitra logistik</h1></div></div>
<p class="muted">Layanan pengiriman dari mitra logistik terverifikasi. Cari berdasarkan wilayah tujuan atau nama mitra, lalu hubungi mitra untuk pengiriman antar-kota.</p>

<form class="filter-row" method="GET" action="{{ route('partner.directory.logistics') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari wilayah tujuan atau nama mitra, mis. Medan…" aria-label="Cari">
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($services->isEmpty())
    <div class="empty">Belum ada layanan logistik yang cocok.</div>
@else
    @foreach($services as $s)
        <section class="panel" style="margin-bottom:1rem">
            <div class="section-head" style="margin-bottom:.4rem">
                <div><b style="color:var(--ink);font-size:1.05rem">{{ $s->partner->business_name }}</b> <span class="muted small">· {{ $s->name }}</span></div>
                <span class="badge info"><x-icon name="truck" :size="13" /> {{ $s->eta_min }}–{{ $s->eta_max }} hari</span>
            </div>
            <p class="muted small" style="margin:0 0 .5rem">{{ $s->partner->city }}@if($s->coverage) · Jangkauan: {{ $s->coverage }}@endif</p>
            @if($s->description)<p style="margin:0 0 .5rem">{{ $s->description }}</p>@endif
            <p style="margin:0"><b style="color:var(--ink)">@rp($s->price_per_kg)</b> per kg <span class="muted small">· minimum @rp($s->min_charge) · kontak {{ $s->partner->contact_phone }}</span></p>
        </section>
    @endforeach
    {{ $services->links() }}
@endif
@endsection
