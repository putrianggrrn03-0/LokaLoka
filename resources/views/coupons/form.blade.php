@extends('layouts.panel')
@section('title', $coupon ? 'Ubah Kupon' : 'Buat Kupon')

@section('panel')
@php
    $v = fn ($k, $d = '') => old($k, $coupon?->{$k} ?? $d);
    $dt = fn ($k) => old($k, $coupon?->{$k}?->format('Y-m-d\TH:i'));
@endphp
<x-back :href="route($base.'.index')" label="Kembali ke kupon" />
<div class="main-head"><div><span class="eyebrow">{{ $admin ? 'Promosi platform' : 'Promosi toko' }}</span><h1>{{ $coupon ? 'Ubah kupon' : 'Buat kupon' }}</h1></div></div>

<form class="panel" method="POST" action="{{ $coupon ? route($base.'.update', $coupon->id) : route($base.'.store') }}">
    @csrf
    @if($coupon) @method('PUT') @endif

    <div class="row">
        <div class="field">
            <label for="code">Kode kupon</label>
            <input id="code" name="code" value="{{ $v('code') }}" maxlength="30" required style="text-transform:uppercase" placeholder="MIS. LOKAL10">
            <div class="hint">Huruf, angka, - dan _ saja. Pembeli mengetik kode ini saat checkout.</div>
        </div>
        <div class="field">
            <label for="title">Judul</label>
            <input id="title" name="title" value="{{ $v('title') }}" maxlength="100" required placeholder="Diskon belanja pertama">
        </div>
    </div>

    <div class="row-3">
        <div class="field">
            <label for="type">Jenis</label>
            <select id="type" name="type">
                @foreach(\App\Models\Coupon::TYPES as $k => $label)<option value="{{ $k }}" @selected($v('type', 'percent') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="field" id="f-value">
            <label for="value" id="value-label">Nilai</label>
            <input id="value" type="number" name="value" value="{{ $v('value') }}" min="0">
        </div>
        <div class="field">
            <label for="max_discount">Maks. potongan (Rp)</label>
            <input id="max_discount" type="number" name="max_discount" value="{{ $v('max_discount') }}" min="1000">
            <div class="hint">Opsional. Batas atas untuk persen / gratis ongkir.</div>
        </div>
    </div>

    <div class="row-3">
        <div class="field">
            <label for="min_subtotal">Min. belanja (Rp)</label>
            <input id="min_subtotal" type="number" name="min_subtotal" value="{{ $v('min_subtotal', 0) }}" min="0">
        </div>
        <div class="field">
            <label for="quota">Kuota total</label>
            <input id="quota" type="number" name="quota" value="{{ $v('quota') }}" min="1" placeholder="Tanpa batas">
        </div>
        <div class="field">
            <label for="per_user_limit">Maks. per pembeli</label>
            <input id="per_user_limit" type="number" name="per_user_limit" value="{{ $v('per_user_limit', 1) }}" min="1" required>
        </div>
    </div>

    <div class="row">
        <div class="field"><label for="starts_at">Mulai berlaku</label><input id="starts_at" type="datetime-local" name="starts_at" value="{{ $dt('starts_at') }}"></div>
        <div class="field"><label for="ends_at">Berakhir</label><input id="ends_at" type="datetime-local" name="ends_at" value="{{ $dt('ends_at') }}"></div>
    </div>

    <div class="field check">
        <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon?->is_active ?? true))>
        <label for="is_active" style="margin:0;font-weight:400">Kupon aktif</label>
    </div>

    <div class="actions">
        <button class="btn" type="submit">{{ $coupon ? 'Simpan perubahan' : 'Buat kupon' }}</button>
        <a class="btn outline" href="{{ route($base.'.index') }}">Batal</a>
    </div>
</form>
@push('scripts')
<script>
(function () {
    var t = document.getElementById('type'), f = document.getElementById('f-value'), l = document.getElementById('value-label');
    function s() { f.style.display = t.value === 'free_shipping' ? 'none' : ''; l.textContent = t.value === 'percent' ? 'Persen potongan (1–100)' : 'Nominal potongan (Rp)'; }
    t.addEventListener('change', s); s();
})();
</script>
@endpush
@endsection
