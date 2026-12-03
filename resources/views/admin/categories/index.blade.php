@extends('layouts.panel')
@section('title', 'Kategori')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Katalog</span><h1>Kategori</h1></div>
</div>

<div class="two-col">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Produk</th><th></th></tr></thead>
            <tbody>
            @forelse($categories as $c)
                <tr>
                    <td><b style="color:var(--ink)">{{ $c->name }}</b><br><span class="muted small">{{ $c->description ?: '-' }}</span></td>
                    <td>{{ $c->products_count }}</td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route('admin.categories.edit', $c->id) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')
                                <button class="btn danger sm" type="submit" @disabled($c->products_count > 0) title="{{ $c->products_count > 0 ? 'Masih dipakai produk' : '' }}">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada kategori.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <form class="panel" method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <h3>Tambah kategori</h3>
        <div class="field"><label for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="80"></div>
        <div class="field"><label for="description">Deskripsi (opsional)</label><input id="description" type="text" name="description" value="{{ old('description') }}" maxlength="200"></div>
        <button class="btn block" type="submit">Tambah</button>
    </form>
</div>
@endsection
