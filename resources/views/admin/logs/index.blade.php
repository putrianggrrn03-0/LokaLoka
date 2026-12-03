@extends('layouts.panel')
@section('title', 'Log aktivitas')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Sistem</span><h1>Log aktivitas admin</h1><span class="muted small">Jejak semua tindakan admin demi akuntabilitas.</span></div>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.logs') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari deskripsi tindakan…" aria-label="Cari log">
    <select name="jenis" aria-label="Jenis">
        <option value="">Semua jenis</option>
        @foreach(['buyer' => 'Pembeli', 'partner' => 'Mitra', 'product' => 'Produk', 'order' => 'Pesanan', 'review' => 'Ulasan', 'category' => 'Kategori'] as $k => $l)
            <option value="{{ $k }}" @selected($group === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($logs->isEmpty())
    <div class="empty">Belum ada log.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Admin</th><th>Jenis</th><th>Tindakan</th></tr></thead>
            <tbody>
            @foreach($logs as $l)
                <tr>
                    <td class="small">{{ $l->created_at->translatedFormat('d M Y, H:i') }}</td>
                    <td class="small">{{ $l->admin?->name ?? 'Admin' }}</td>
                    <td><span class="badge info">{{ $l->subject_type ?: '-' }}</span></td>
                    <td>{{ $l->description }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endif
@endsection
