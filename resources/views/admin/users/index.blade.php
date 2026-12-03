@extends('layouts.panel')
@section('title', 'Semua pengguna')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Layanan pelanggan</span><h1>Semua pengguna</h1></div></div>

<form class="filter-row" method="GET" action="{{ route('admin.users.index') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, telepon, atau kota…" aria-label="Cari">
    <select name="peran" aria-label="Peran">
        <option value="">Semua peran</option>
        <option value="buyer" @selected($role === 'buyer')>Pembeli</option>
        @foreach(\App\Models\Partner::TYPES as $k => $l)<option value="{{ $k }}" @selected($role === $k)>{{ $k === 'logistics' ? 'Kurir / '.$l : $l }}</option>@endforeach
    </select>
    <select name="status" aria-label="Status"><option value="">Semua status</option><option value="aktif" @selected($state === 'aktif')>Aktif</option><option value="nonaktif" @selected($state === 'nonaktif')>Nonaktif</option></select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($users->isEmpty())
    <div class="empty">Tidak ada pengguna pada filter ini.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Kontak</th><th>Kota</th><th>Terakhir masuk</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($users as $x)
                <tr>
                    <td><b style="color:var(--ink)">{{ $x->name }}</b><br><span class="muted small">terdaftar {{ $x->created_at->translatedFormat('d M Y') }}</span></td>
                    <td class="small">{{ $x->role === 'buyer' ? 'Pembeli' : (\App\Models\Partner::TYPES[$x->role] ?? $x->role) }}</td>
                    <td class="small">{{ $x->email }}<br><span class="muted">{{ $x->phone ?: '-' }}</span></td>
                    <td class="small">{{ $x->city ?: '-' }}</td>
                    <td class="small">{{ $x->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                    <td><span class="badge {{ $x->is_active ? 'approved' : 'rejected' }}">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td><a class="btn outline sm" href="{{ route('admin.users.show', $x->id) }}">Data lengkap</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endif
@endsection
