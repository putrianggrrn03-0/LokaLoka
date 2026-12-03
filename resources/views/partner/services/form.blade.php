@extends('layouts.panel')
@section('title', $item->exists ? 'Ubah layanan' : 'Tambah layanan')

@section('panel')
<x-back :href="route('partner.services.index')" label="Kembali ke layanan" />
<div class="main-head"><div><span class="eyebrow">Mitra logistik</span><h1>{{ $item->exists ? 'Ubah layanan' : 'Tambah layanan' }}</h1></div></div>

<form class="panel" style="max-width:680px" method="POST" action="{{ $item->exists ? route('partner.services.update', $item->id) : route('partner.services.store') }}">
    @csrf
    @if($item->exists) @method('PUT') @endif
    <div class="field"><label for="name">Nama layanan</label><input id="name" type="text" name="name" value="{{ old('name', $item->name) }}" required maxlength="120" placeholder="Reguler, Kargo, Same day…"></div>
    <div class="field"><label for="coverage">Wilayah jangkauan</label><textarea id="coverage" name="coverage" rows="2" maxlength="1000" placeholder="Medan, Pematangsiantar, Dairi, Simalungun, …">{{ old('coverage', $item->coverage) }}</textarea></div>
    <div class="row">
        <div class="field"><label for="price_per_kg">Tarif per kg (Rp)</label><input id="price_per_kg" type="number" name="price_per_kg" min="0" value="{{ old('price_per_kg', $item->price_per_kg) }}" required></div>
        <div class="field"><label for="min_charge">Tarif minimum (Rp)</label><input id="min_charge" type="number" name="min_charge" min="0" value="{{ old('min_charge', $item->min_charge) }}" required></div>
    </div>
    <div class="row">
        <div class="field"><label for="eta_min">Estimasi tercepat (hari)</label><input id="eta_min" type="number" name="eta_min" min="0" value="{{ old('eta_min', $item->eta_min) }}" required></div>
        <div class="field"><label for="eta_max">Estimasi terlama (hari)</label><input id="eta_max" type="number" name="eta_max" min="0" value="{{ old('eta_max', $item->eta_max) }}" required></div>
    </div>
    <div class="field"><label for="description">Keterangan</label><textarea id="description" name="description" rows="3" maxlength="2000">{{ old('description', $item->description) }}</textarea></div>
    <div class="field check"><input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))><label for="is_active" style="margin:0;font-weight:400">Tampilkan di direktori</label></div>
    <button class="btn" type="submit">Simpan</button>
</form>
@endsection
