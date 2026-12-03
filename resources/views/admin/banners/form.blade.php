@extends('layouts.panel')
@section('title', $banner->exists ? 'Ubah banner' : 'Tambah banner')

@section('panel')
@php $editing = $banner->exists; @endphp
<x-back :href="route('admin.banners.index')" label="Kembali ke daftar banner" />
<div class="main-head"><div><span class="eyebrow">Iklan &amp; banner</span><h1>{{ $editing ? 'Ubah banner' : 'Tambah banner' }}</h1></div></div>

<form class="panel" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.banners.update', $banner->id) : route('admin.banners.store') }}" style="max-width:820px">
    @csrf @if($editing) @method('PUT') @endif

    <div class="field">
        <label for="placement">Posisi tayang</label>
        <select id="placement" name="placement" required>
            @foreach(\App\Models\Banner::PLACEMENTS as $key => [$label, $size])
                <option value="{{ $key }}" data-size="{{ $size }}" @selected(old('placement', $banner->placement) === $key)>{{ $label }} — {{ $size }}</option>
            @endforeach
        </select>
        @error('placement')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="image">Foto banner {{ $editing ? '(kosongkan bila tidak diganti)' : '' }}</label>
        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @if(! $editing) required @endif>
        <div class="hint" id="size-hint">Gunakan foto berkualitas baik, JPG/PNG/WebP maksimal 4 MB. Ukuran yang disarankan mengikuti posisi di atas.</div>
        @error('image')<div class="err">{{ $message }}</div>@enderror
        <div class="preview-banner" style="margin-top:.6rem;height:auto;aspect-ratio:5/2;max-width:520px"><img id="preview" src="{{ $editing ? $banner->image_url : '' }}" alt="" @if(! $editing) style="display:none" @endif></div>
    </div>

    <div class="row">
        <div class="field"><label for="title">Judul (opsional)</label><input id="title" name="title" maxlength="80" value="{{ old('title', $banner->title) }}" placeholder="Mis. Diskon Tenun 30%"></div>
        <div class="field"><label for="badge">Label kecil (opsional)</label><input id="badge" name="badge" maxlength="24" value="{{ old('badge', $banner->badge) }}" placeholder="Mis. PROMO"></div>
    </div>
    <div class="field"><label for="subtitle">Keterangan (opsional)</label><input id="subtitle" name="subtitle" maxlength="140" value="{{ old('subtitle', $banner->subtitle) }}" placeholder="Mis. Khusus minggu ini"></div>
    <div class="hint" style="margin:-.4rem 0 1rem">Jika judul, label, dan keterangan dikosongkan, foto tampil polos (cocok untuk foto yang sudah memuat teks sendiri).</div>

    <div class="row">
        <div class="field"><label for="cta_label">Teks tombol (opsional)</label><input id="cta_label" name="cta_label" maxlength="30" value="{{ old('cta_label', $banner->cta_label) }}" placeholder="Mis. Belanja sekarang"></div>
        <div class="field">
            <label for="link_url">Tautan tujuan (opsional)</label>
            <input id="link_url" name="link_url" maxlength="300" value="{{ old('link_url', $banner->link_url) }}" placeholder="/katalog atau https://…">
            @error('link_url')<div class="err">{{ $message }}</div>@enderror
            <div class="hint">Halaman Lokaloka (mis. <code>/katalog</code>, <code>/promo</code>, <code>/toko</code>) atau alamat <code>https://…</code></div>
        </div>
    </div>

    <div class="row">
        <div class="field"><label for="starts_at">Mulai tayang</label><input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $banner->starts_at?->format('Y-m-d\TH:i')) }}"></div>
        <div class="field">
            <label for="ends_at">Selesai tayang</label>
            <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $banner->ends_at?->format('Y-m-d\TH:i')) }}">
            @error('ends_at')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="row">
        <div class="field"><label for="sort_order">Urutan (kecil tampil lebih dulu)</label><input id="sort_order" type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $banner->sort_order ?? 0) }}"></div>
        <div class="field" style="align-self:end"><label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> Aktifkan banner ini</label></div>
    </div>

    <div class="actions"><button class="btn" type="submit">{{ $editing ? 'Simpan perubahan' : 'Tambah banner' }}</button><a class="btn outline" href="{{ route('admin.banners.index') }}">Batal</a></div>
</form>

@push('scripts')
@once
<script>
(function () {
    var f = document.getElementById('image'), p = document.getElementById('preview'), sel = document.getElementById('placement'), hint = document.getElementById('size-hint');
    if (f) f.addEventListener('change', function () {
        if (f.files && f.files[0]) { p.src = URL.createObjectURL(f.files[0]); p.style.display = 'block'; }
    });
    function upd() { var o = sel.options[sel.selectedIndex]; hint.textContent = 'Ukuran yang disarankan untuk posisi ini: ' + o.dataset.size + '. JPG/PNG/WebP maksimal 4 MB.'; }
    if (sel) { sel.addEventListener('change', upd); upd(); }
})();
</script>
@endonce
@endpush
@endsection
