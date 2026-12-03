@extends('layouts.panel')
@section('title', 'Layanan Pengiriman')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Mitra logistik</span><h1>Layanan pengiriman</h1></div>
    <a class="btn" href="{{ route('partner.services.create') }}"><x-icon name="plus" :size="16" /> Tambah layanan</a>
</div>
<p class="muted">Layanan aktif tampil di <a href="{{ route('logistics.directory') }}" target="_blank" rel="noopener" style="color:var(--primary);font-weight:600">direktori logistik</a> yang dilihat penjual.</p>

@if($items->isEmpty())
    <div class="empty">Belum ada layanan.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Layanan</th><th>Tarif / kg</th><th>Tarif minimum</th><th>Estimasi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($items as $i)
                <tr>
                    <td><b style="color:var(--ink)">{{ $i->name }}</b><br><span class="muted small">{{ \Illuminate\Support\Str::limit($i->coverage, 70) }}</span></td>
                    <td>@rp($i->price_per_kg)</td>
                    <td>@rp($i->min_charge)</td>
                    <td>{{ $i->eta_min }}–{{ $i->eta_max }} hari</td>
                    <td><span class="badge {{ $i->is_active ? 'approved' : 'rejected' }}">{{ $i->is_active ? 'Tampil' : 'Disembunyikan' }}</span></td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route('partner.services.edit', $i->id) }}">Ubah</a>
                            <form method="POST" action="{{ route('partner.services.destroy', $i->id) }}" onsubmit="return confirm('Hapus layanan ini?')">@csrf @method('DELETE')
                                <button class="btn danger sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
@endif
@endsection
