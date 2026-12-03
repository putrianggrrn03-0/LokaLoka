@extends('layouts.panel')
@section('title', 'Pembeli')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Pengguna</span>
        <h1>Pembeli</h1>
        <span class="muted small">{{ $total }} akun terdaftar @if($blocked)· {{ $blocked }} dinonaktifkan @endif</span>
    </div>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.buyers.index') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau telepon…" aria-label="Cari pembeli">
    <select name="status" aria-label="Status">
        <option value="">Semua status</option>
        <option value="aktif" @selected($status === 'aktif')>Aktif</option>
        <option value="diblokir" @selected($status === 'diblokir')>Dinonaktifkan</option>
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($buyers->isEmpty())
    <div class="empty">Tidak ada pembeli yang cocok.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pembeli</th><th>Kontak</th><th>Pesanan</th><th>Total belanja</th><th>Aktivitas</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($buyers as $b)
                <tr>
                    <td>
                        <div style="display:flex;gap:.7rem;align-items:center">
                            <x-avatar :src="$b->avatar_url" :name="$b->name" :size="36" />
                            <div><b style="color:var(--ink)">{{ $b->name }}</b><br><span class="muted small">{{ $b->email }}</span></div>
                        </div>
                    </td>
                    <td class="small">{{ $b->phone ?: '-' }}<br><span class="muted">{{ $b->city ?: '-' }}</span></td>
                    <td>{{ $b->orders_count }}</td>
                    <td>@rp($b->spent ?? 0)</td>
                    <td class="small">Daftar {{ $b->created_at->translatedFormat('d M Y') }}<br><span class="muted">Masuk: {{ $b->last_login_at ? $b->last_login_at->diffForHumans() : 'belum pernah' }}</span></td>
                    <td><span class="badge {{ $b->is_active ? 'approved' : 'rejected' }}">{{ $b->is_active ? 'Aktif' : 'Dinonaktifkan' }}</span></td>
                    <td><a class="btn outline sm" href="{{ route('admin.buyers.show', $b->id) }}">Detail</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $buyers->links() }}
@endif
@endsection
