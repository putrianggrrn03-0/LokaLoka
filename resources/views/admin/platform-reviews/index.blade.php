@extends('layouts.panel')
@section('title', 'Ulasan platform')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Layanan pelanggan</span>
        <h1>Ulasan platform</h1>
        <span class="muted small">{{ $total }} ulasan · rata-rata tampil {{ $total ? number_format($avg, 1, ',', '') : '-' }} · {{ $hidden }} disembunyikan</span>
    </div>
    <a class="btn outline sm" href="{{ route('platform.reviews') }}" target="_blank" rel="noopener">Lihat halaman publik</a>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.platform-reviews.index') }}">
    <select name="status" aria-label="Status">
        <option value="">Semua status</option>
        <option value="published" @selected($status === 'published')>Tampil</option>
        <option value="hidden" @selected($status === 'hidden')>Disembunyikan</option>
    </select>
    <select name="rating" aria-label="Rating">
        <option value="">Semua rating</option>
        @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected($rating === $i)>{{ $i }} bintang</option>@endfor
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Saring</button>
</form>

@if($reviews->isEmpty())
    <div class="empty">Belum ada ulasan.</div>
@else
    <div style="display:grid;gap:.8rem">
        @foreach($reviews as $r)
            <section class="panel">
                <div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap">
                    <b>{{ $r->user->name }}</b>
                    <span class="badge pending">{{ $r->role_label }}</span>
                    <x-stars :value="$r->rating" />
                    <span class="badge {{ $r->status === 'published' ? 'approved' : 'rejected' }}">{{ $r->status === 'published' ? 'Tampil' : 'Disembunyikan' }}</span>
                    @if($r->is_featured)<span class="badge approved">Disematkan</span>@endif
                    <span class="muted small" style="margin-left:auto">{{ $r->created_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
                <p style="margin:.7rem 0">{{ $r->comment }}</p>

                <form method="POST" action="{{ route('admin.platform-reviews.reply', $r->id) }}" style="display:flex;gap:.5rem;margin-bottom:.7rem">
                    @csrf
                    <input type="text" name="reply" value="{{ $r->reply }}" maxlength="500" placeholder="Tulis tanggapan Lokaloka (tampil di bawah ulasan)" aria-label="Tanggapan" style="flex:1">
                    <button class="btn sm" type="submit">Simpan</button>
                </form>

                <div class="actions">
                    <form method="POST" action="{{ route('admin.platform-reviews.toggle', $r->id) }}">@csrf<button class="btn outline sm" type="submit">{{ $r->status === 'published' ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
                    <form method="POST" action="{{ route('admin.platform-reviews.feature', $r->id) }}">@csrf<button class="btn outline sm" type="submit">{{ $r->is_featured ? 'Lepas sematan' : 'Sematkan' }}</button></form>
                    <a class="btn outline sm" href="{{ route('admin.users.show', $r->user_id) }}">Data pengguna</a>
                    <form method="POST" action="{{ route('admin.platform-reviews.destroy', $r->id) }}" onsubmit="return confirm('Hapus ulasan ini permanen?')">@csrf @method('DELETE')<button class="btn danger sm" type="submit">Hapus</button></form>
                </div>
            </section>
        @endforeach
    </div>
    {{ $reviews->links() }}
@endif
@endsection
