@extends('layouts.panel')
@section('title', 'Tiket bantuan')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Layanan pelanggan</span><h1>Tiket bantuan</h1></div></div>

<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ $status === 'aktif' ? 'active' : '' }}" href="{{ route('admin.tickets.index') }}">Aktif ({{ ($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['waiting'] ?? 0) }})</a>
    @foreach(\App\Models\Ticket::STATUS as $k => [$l])
        <a class="chip {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.tickets.index', ['status' => $k]) }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
</div>

<form class="filter-row" method="GET" action="{{ route('admin.tickets.index') }}">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode, judul, nama, atau email…" aria-label="Cari">
    <select name="kategori" aria-label="Kategori"><option value="">Semua kategori</option>
        @foreach(\App\Models\Ticket::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($category === $k)>{{ $l }}</option>@endforeach</select>
    <label class="small" style="display:flex;gap:.3rem;align-items:center"><input type="checkbox" name="milik_saya" value="1" @checked($mine)> Tiket saya</label>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($tickets->isEmpty())
    <div class="empty">Tidak ada tiket pada filter ini.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tiket</th><th>Pelapor</th><th>Pihak terkait</th><th>Prioritas</th><th>Status</th><th>Penangan</th><th>Aktivitas</th><th></th></tr></thead>
            <tbody>
            @foreach($tickets as $t)
                <tr>
                    <td><b style="color:var(--ink)">{{ \Illuminate\Support\Str::limit($t->subject, 46) }}</b><br><span class="muted small">{{ $t->code }} · {{ $t->category_label }}@if($t->order) · {{ $t->order->code }}@endif</span></td>
                    <td class="small">{{ $t->user->name }}<br><span class="muted">{{ $t->user->role }}</span></td>
                    <td class="small">{{ $t->against?->name ?? '-' }}</td>
                    <td><span class="badge {{ in_array($t->priority, ['high', 'urgent']) ? 'rejected' : 'pending' }}">{{ $t->priority_label }}</span></td>
                    <td><span class="badge {{ $t->status_class }}">{{ $t->status_label }}</span></td>
                    <td class="small">{{ $t->assignee?->name ?? '-' }}</td>
                    <td class="small">{{ $t->last_activity_at?->diffForHumans() }}</td>
                    <td><a class="btn outline sm" href="{{ route('admin.tickets.show', $t->code) }}">Tangani</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
@endif
@endsection
