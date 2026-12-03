@extends('layouts.panel')
@section('title', 'Produk')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Katalog</span><h1>Produk</h1></div>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.products.index') }}">
    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama produk…" aria-label="Cari produk">
    <select name="status" aria-label="Status">
        <option value="">Semua status</option>
        <option value="aktif" @selected($filters['status'] === 'aktif')>Tampil</option>
        <option value="disembunyikan" @selected($filters['status'] === 'disembunyikan')>Disembunyikan</option>
        <option value="habis" @selected($filters['status'] === 'habis')>Stok habis</option>
    </select>
    <select name="kategori" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) $filters['kategori'] === (string) $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="toko" aria-label="Toko">
        <option value="">Semua toko</option>
        @foreach($shops as $s)<option value="{{ $s->id }}" @selected((string) $filters['toko'] === (string) $s->id)>{{ $s->name }}</option>@endforeach
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($products->isEmpty())
    <div class="empty">Tidak ada produk yang cocok.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Produk</th><th>Toko</th><th>Harga</th><th>Stok</th><th>Status</th><th style="min-width:200px"></th></tr></thead>
            <tbody>
            @foreach($products as $p)
                <tr>
                    <td>
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <div class="order-thumb">@if($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<div class="ph ph-{{ $p->id % 4 }}"><x-icon name="package" :size="18" /></div>@endif</div>
                            <div><b style="color:var(--ink)">{{ $p->name }}</b><br><span class="muted small">{{ $p->category?->name ?? 'Tanpa kategori' }}</span></div>
                        </div>
                    </td>
                    <td class="small">{{ $p->shop->name }}<br>@if($p->shop->partner && $p->shop->partner->status !== 'approved')<span class="badge {{ $p->shop->partner->status }}">{{ $p->shop->partner->status_label }}</span>@endif</td>
                    <td>@rp($p->price)</td>
                    <td>{{ $p->stock }}</td>
                    <td><span class="badge {{ $p->is_active ? 'approved' : 'rejected' }}">{{ $p->is_active ? 'Tampil' : 'Disembunyikan' }}</span></td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route('product.show', $p->slug) }}" target="_blank" rel="noopener">Lihat</a>
                            <form method="POST" action="{{ route('admin.products.toggle', $p->id) }}">@csrf
                                <button class="btn outline sm" type="submit">{{ $p->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.destroy', $p->id) }}" onsubmit="return confirm('Hapus produk ini permanen?')">@csrf @method('DELETE')
                                <button class="btn danger sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
@endif
@endsection
