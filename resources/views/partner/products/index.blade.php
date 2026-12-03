@extends('layouts.panel')
@section('title', 'Produk Saya')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Penjualan</span>
        <h1>Produk saya</h1>
    </div>
    <a class="btn" href="{{ route('partner.products.create') }}"><x-icon name="plus" :size="16" /> Tambah produk</a>
</div>

@if($products->isEmpty())
    <div class="empty">Belum ada produk. Mulai dengan menambahkan produk pertama Anda.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($products as $p)
                <tr>
                    <td>
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <div class="order-thumb">
                                @if($p->image_url)<img src="{{ $p->image_url }}" alt="">@else<div class="ph ph-{{ $p->id % 4 }}"><x-icon :name="$p->category->icon" :size="20" /></div>@endif
                            </div>
                            <b style="color:var(--ink)">{{ $p->name }}</b>
                        </div>
                    </td>
                    <td>{{ $p->category->name }}</td>
                    <td>@rp($p->price)</td>
                    <td><span class="{{ $p->stock <= 5 ? 'badge pending' : '' }}">{{ $p->stock }} {{ $p->unit }}</span></td>
                    <td><span class="badge {{ $p->is_active ? 'on' : 'off' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route('partner.products.edit', $p->id) }}"><x-icon name="edit" :size="14" /> Ubah</a>
                            <form method="POST" action="{{ route('partner.products.destroy', $p->id) }}" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf @method('DELETE')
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
