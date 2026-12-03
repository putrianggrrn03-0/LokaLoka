@extends('layouts.panel')
@section('title', 'Kupon')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">{{ $admin ? 'Promosi platform' : 'Promosi toko' }}</span>
        <h1>Kupon {{ $admin ? 'platform' : 'toko' }}</h1>
        <p class="muted small" style="margin:.2rem 0 0">{{ $admin ? 'Potongan kupon platform ditanggung Lokaloka; penjual tetap menerima nominal penuh.' : 'Potongan kupon toko ditanggung toko Anda; komisi dihitung dari harga setelah potongan.' }}</p>
    </div>
    <a class="btn" href="{{ route($base.'.create') }}"><x-icon name="plus" :size="16" /> Buat kupon</a>
</div>

@if($coupons->isEmpty())
    <div class="empty">Belum ada kupon.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Manfaat</th><th>Syarat</th><th>Terpakai</th><th>Masa berlaku</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($coupons as $c)
                <tr>
                    <td><b style="color:var(--ink);font-family:ui-monospace,Menlo,Consolas,monospace">{{ $c->code }}</b><div class="small muted">{{ $c->title }}</div></td>
                    <td>{{ $c->benefit }}</td>
                    <td class="small">Min. belanja @rp($c->min_subtotal)<br>{{ $c->per_user_limit }}× per pembeli</td>
                    <td>{{ $c->used_count }}{{ $c->quota !== null ? ' / '.$c->quota : '' }}</td>
                    <td class="small">{{ $c->starts_at?->translatedFormat('d M Y') ?: 'Sekarang' }} – {{ $c->ends_at?->translatedFormat('d M Y') ?: 'Tanpa batas' }}</td>
                    <td><span class="badge {{ $c->state === 'Aktif' ? 'on' : 'off' }}">{{ $c->state }}</span></td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route($base.'.edit', $c->id) }}"><x-icon name="edit" :size="14" /> Ubah</a>
                            <form method="POST" action="{{ route($base.'.destroy', $c->id) }}" onsubmit="return confirm('Hapus kupon ini?')">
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
    {{ $coupons->links() }}
@endif
@endsection
