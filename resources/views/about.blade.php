@extends('layouts.app')
@section('title', 'Tentang')

@section('content')
<div class="container page-pad">
    <x-back :href="route('home')" />
    <h1 class="page-title" style="margin-bottom:.4rem">Lebih dari sekadar tempat jual beli.</h1>
    <p class="muted" style="max-width:40em">Lokaloka mempertemukan UMKM, produsen lokal, dan pengrajin daerah dengan pembeli yang mencari produk berkualitas, lengkap dengan cerita di baliknya.</p>

    <div class="grid cols-2" style="align-items:start;margin-top:1.6rem">
        <div class="panel">
            <span class="eyebrow">Visi</span>
            <p style="margin:0;color:var(--ink);font-size:1.05rem">Menjadi ekosistem marketplace dan kemitraan digital yang memperkuat daya saing UMKM lokal Indonesia serta memperluas akses pasar produk daerah.</p>
        </div>
        <div class="panel">
            <span class="eyebrow">Wilayah awal</span>
            <p style="margin:0">Validasi dimulai di Sumatera Utara (Medan, Pematangsiantar, Dairi, Simalungun, dan sekitarnya), dengan sistem yang dirancang agar dapat berkembang ke seluruh Indonesia.</p>
        </div>
    </div>

    <div class="panel" style="margin-top:1.4rem">
        <span class="eyebrow">Misi</span>
        <div class="grid cols-2" style="gap:1rem 2rem">
            @foreach([
                'Mempermudah UMKM memasarkan produk secara digital.',
                'Menghubungkan produsen, penjual, dan pembeli.',
                'Membantu UMKM mengelola stok, pesanan, dan penjualan.',
                'Memperkenalkan potensi produk unggulan daerah.',
                'Membangun jaringan kemitraan bisnis yang berkelanjutan.',
                'Meningkatkan kepercayaan konsumen terhadap produk lokal.',
                'Menyediakan informasi bisnis berbasis data untuk pengambilan keputusan.',
            ] as $m)
                <div style="display:flex;gap:.7rem;align-items:flex-start"><span style="color:var(--primary);margin-top:.15rem"><x-icon name="check" :size="18" /></span><span>{{ $m }}</span></div>
            @endforeach
        </div>
    </div>

    @guest
        <div style="margin:2rem 0 1rem"><a class="btn lg" href="{{ route('catalog') }}">Mulai belanja <x-icon name="arrow" :size="16" /></a></div>
    @endguest
</div>
@endsection
