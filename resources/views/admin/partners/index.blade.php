@extends('layouts.panel')
@section('title', 'Mitra')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Pengguna</span>
        <h1>Mitra</h1>
    </div>
</div>

<div class="chips" style="margin-bottom:1rem">
    @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'suspended' => 'Ditangguhkan', 'rejected' => 'Ditolak'] as $key => $label)
        <a class="chip {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.partners.index', array_filter(['status' => $key, 'tipe' => $type, 'q' => $search])) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
    <a class="chip {{ $status === 'all' ? 'active' : '' }}" href="{{ route('admin.partners.index', array_filter(['status' => 'all', 'tipe' => $type, 'q' => $search])) }}">Semua ({{ $counts->sum() }})</a>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.partners.index') }}">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama usaha, kota, pemilik, atau email…" aria-label="Cari mitra">
    <select name="tipe" aria-label="Jenis mitra">
        <option value="">Semua jenis</option>
        @foreach(\App\Models\Partner::TYPES as $key => $label)
            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($partners->isEmpty())
    <div class="empty">Tidak ada data pada filter ini.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Usaha</th><th>Jenis</th><th>Pemilik</th><th>Status</th><th>Terdaftar</th><th style="min-width:170px"></th></tr></thead>
            <tbody>
            @foreach($partners as $p)
                <tr>
                    <td>
                        <b style="color:var(--ink)">{{ $p->business_name }}</b><br>
                        <span class="muted small">{{ $p->city }}, {{ $p->province }}</span>
                    </td>
                    <td>{{ $p->type_label }}</td>
                    <td class="small">{{ $p->user->name }}<br><span class="muted">{{ $p->user->email }}</span></td>
                    <td>
                        <span class="badge {{ $p->status }}">{{ $p->status_label }}</span>
                        @if($p->review_note && in_array($p->status, ['rejected', 'suspended'], true))<br><span class="muted small">{{ \Illuminate\Support\Str::limit($p->review_note, 60) }}</span>@endif
                    </td>
                    <td class="small">{{ $p->created_at->translatedFormat('d M Y') }}</td>
                    <td>
                        <div class="actions">
                            <a class="btn outline sm" href="{{ route('admin.partners.show', $p->id) }}">Detail</a>
                            @if($p->status === 'pending')
                                <form method="POST" action="{{ route('admin.partners.approve', $p->id) }}">@csrf
                                    <button class="btn sm" type="submit"><x-icon name="check" :size="14" /> Setujui</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $partners->links() }}
@endif
@endsection
