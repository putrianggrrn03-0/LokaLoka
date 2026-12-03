@extends('layouts.panel')
@section('title', 'Log keamanan')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Sistem</span><h1>Log keamanan</h1></div></div>

<div class="stat-grid">
    <div class="panel stat"><span class="ico"><x-icon name="shield" :size="22" /></span><div><b>{{ $failed24 }}</b><span>Gagal masuk / terkunci (24 jam)</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="user" :size="22" /></span><div><b>{{ $withTwoFactor }}</b><span>Akun dengan 2FA</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="shield" :size="22" /></span><div><b>{{ $adminsNo2fa }}</b><span>Admin tanpa 2FA</span></div></div>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.security') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari email atau alamat IP…" aria-label="Cari">
    <select name="jenis" aria-label="Jenis kejadian">
        <option value="">Semua kejadian</option>
        @foreach(\App\Models\SecurityEvent::TYPES as $key => [$label])
            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($events->isEmpty())
    <div class="empty">Tidak ada catatan pada filter ini.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Kejadian</th><th>Akun</th><th>IP</th><th>Perangkat</th></tr></thead>
            <tbody>
            @foreach($events as $e)
                <tr>
                    <td class="small">{{ $e->created_at?->translatedFormat('d M Y, H:i:s') }}</td>
                    <td><span class="badge {{ $e->class }}">{{ $e->label }}</span>@if($e->detail)<br><span class="muted small">{{ $e->detail }}</span>@endif</td>
                    <td class="small">{{ $e->user?->name ?? '-' }}<br><span class="muted">{{ $e->email }}</span></td>
                    <td class="small">{{ $e->ip }}</td>
                    <td class="small muted">{{ \Illuminate\Support\Str::limit($e->user_agent, 50) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $events->links() }}
@endif
<p class="muted small" style="margin-top:1rem">Pengguna yang kehilangan ponsel: buka detail pembeli/mitra lalu pakai tombol "Reset 2FA".</p>
@endsection
