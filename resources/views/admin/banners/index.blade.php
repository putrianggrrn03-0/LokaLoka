@extends('layouts.panel')
@section('title', 'Iklan & banner')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Utama</span>
        <h1>Iklan &amp; banner</h1>
        <span class="muted small">Foto iklan di beranda diunggah dan diatur di sini. Bila sebuah posisi kosong, beranda memakai tampilan bawaan.</span>
    </div>
    <a class="btn" href="{{ route('admin.banners.create', array_filter(['posisi' => $placement])) }}"><x-icon name="plus" :size="16" /> Tambah banner</a>
</div>

<div class="chips" style="margin-bottom:1.2rem">
    <a class="chip {{ ! $placement ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">Semua ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Banner::PLACEMENTS as $key => [$label])
        <a class="chip {{ $placement === $key ? 'active' : '' }}" href="{{ route('admin.banners.index', ['posisi' => $key]) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

@if($banners->isEmpty())
    <div class="empty">Belum ada banner. Klik <b>Tambah banner</b> untuk mengunggah foto iklan pertama.</div>
@else
    <div class="bn-admin">
        @foreach($banners as $b)
            <section class="panel bn-admin-item">
                <img src="{{ $b->image_url }}" alt="">
                <div class="bn-admin-body">
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
                        <b>{{ $b->title ?: 'Tanpa judul' }}</b>
                        <span class="badge {{ $b->state === 'Tayang' ? 'approved' : ($b->state === 'Dijadwalkan' ? 'info' : 'rejected') }}">{{ $b->state }}</span>
                    </div>
                    <div class="muted small">{{ \App\Models\Banner::PLACEMENTS[$b->placement][0] ?? $b->placement }} · urutan {{ $b->sort_order }} · {{ $b->clicks }} klik</div>
                    <div class="muted small">
                        {{ $b->starts_at ? $b->starts_at->translatedFormat('d M Y H:i') : 'Langsung' }} → {{ $b->ends_at ? $b->ends_at->translatedFormat('d M Y H:i') : 'Tanpa batas' }}
                        @if($b->link_url) · <span title="{{ $b->link_url }}">tautan: {{ \Illuminate\Support\Str::limit($b->link_url, 40) }}</span>@endif
                    </div>
                    <div class="actions" style="margin-top:.6rem">
                        <a class="btn outline sm" href="{{ route('admin.banners.edit', $b->id) }}"><x-icon name="edit" :size="14" /> Ubah</a>
                        <form method="POST" action="{{ route('admin.banners.toggle', $b->id) }}">@csrf<button class="btn outline sm" type="submit">{{ $b->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                        <form method="POST" action="{{ route('admin.banners.destroy', $b->id) }}" onsubmit="return confirm('Hapus banner ini beserta fotonya?')">@csrf @method('DELETE')<button class="btn danger sm" type="submit"><x-icon name="trash" :size="14" /> Hapus</button></form>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
@endif
@endsection
