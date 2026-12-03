@extends('layouts.account')
@section('title', $address ? 'Ubah Alamat' : 'Tambah Alamat')

@section('account')
@php
    $v = fn ($key, $default = '') => old($key, $address?->{$key} ?? $default);
    $me = auth()->user();
@endphp
<x-back :href="$next === 'checkout' ? route('cart.index') : route('addresses.index')" />
<h1 class="page-title">{{ $address ? 'Ubah alamat' : 'Tambah alamat' }}</h1>

<form class="panel" method="POST" action="{{ $address ? route('addresses.update', $address->id) : route('addresses.store') }}">
    @csrf
    @if($address) @method('PUT') @endif
    @if($next)<input type="hidden" name="next" value="{{ $next }}">@endif

    <div class="row">
        <div class="field">
            <label for="label">Label alamat</label>
            <input id="label" type="text" name="label" value="{{ $v('label', 'Rumah') }}" placeholder="Rumah, Kantor, ..." required>
        </div>
        <div class="field">
            <label for="recipient_name">Nama penerima</label>
            <input id="recipient_name" type="text" name="recipient_name" value="{{ $v('recipient_name', $me->name) }}" required>
        </div>
    </div>
    <div class="field">
        <label for="phone">No. telepon penerima</label>
        <input id="phone" type="text" name="phone" value="{{ $v('phone', $me->phone) }}" required>
    </div>
    <div class="row">
        <div class="field">
            <label for="province">Provinsi</label>
            <input id="province" type="text" name="province" value="{{ $v('province', 'Sumatera Utara') }}" required>
        </div>
        <div class="field">
            <label for="city">Kota / kabupaten</label>
            <input id="city" type="text" name="city" value="{{ $v('city', $me->city) }}" required>
        </div>
    </div>
    <div class="field">
        <label for="address">Alamat lengkap</label>
        <textarea id="address" name="address" style="min-height:90px" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan" required>{{ $v('address') }}</textarea>
    </div>
    <div class="row">
        <div class="field">
            <label for="postal_code">Kode pos (opsional)</label>
            <input id="postal_code" type="text" name="postal_code" value="{{ $v('postal_code') }}" maxlength="10">
        </div>
    </div>
    <div class="field check">
        <input id="is_default" type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default ?? false))>
        <label for="is_default" style="margin:0;font-weight:400">Jadikan alamat utama</label>
    </div>

    <div class="actions">
        <button class="btn" type="submit">Simpan alamat</button>
        <a class="btn outline" href="{{ $next === 'checkout' ? route('cart.index') : route('addresses.index') }}">Batal</a>
    </div>
</form>
@endsection
