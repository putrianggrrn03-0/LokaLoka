@extends('layouts.panel')
@section('title', 'Akun Saya')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Pengaturan</span><h1>Akun &amp; profil</h1></div>
</div>

<form class="panel" method="POST" action="{{ route('partner.profile.update') }}" enctype="multipart/form-data" style="margin-bottom:1.2rem">
    @csrf @method('PUT')
    <h3>Foto &amp; data pemilik</h3>

    <div class="field">
        <label>Foto profil</label>
        <div class="upload-row">
            <x-avatar :src="$user->avatar_url" :name="$user->name" :size="80" />
            <div>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" style="max-width:320px">
                <div class="hint">JPG, PNG, atau WebP, maksimal 2 MB.</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="field">
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" value="{{ $user->email }}" disabled>
        </div>
    </div>
    <div class="field" style="max-width:340px">
        <label for="phone">No. telepon pribadi</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
    </div>

    <hr class="divider">
    <h3>Data usaha <span class="badge {{ $partner->status }}" style="margin-left:.4rem">{{ $partner->status_label }}</span></h3>
    <div class="row">
        <div class="field">
            <label for="business_name">Nama usaha</label>
            <input id="business_name" type="text" name="business_name" value="{{ old('business_name', $partner->business_name) }}" required>
        </div>
        <div class="field">
            <label for="contact_phone">No. kontak usaha</label>
            <input id="contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone', $partner->contact_phone) }}" required>
        </div>
    </div>
    <div class="field">
        <label for="province">Provinsi</label>
        <input id="province" type="text" name="province" list="province-list" value="{{ old('province', $partner->province) }}" required>
        <datalist id="province-list">@foreach(\App\Models\Partner::PROVINCES as $pv)<option value="{{ $pv }}">@endforeach</datalist>
    </div>
    <div class="row">
        <div class="field">
            <label for="city">Kota / kabupaten</label>
            <input id="city" type="text" name="city" value="{{ old('city', $partner->city) }}" required>
        </div>
        <div class="field">
            <label for="address">Alamat usaha</label>
            <input id="address" type="text" name="address" value="{{ old('address', $partner->address) }}">
        </div>
    </div>
    <div class="field">
        <label for="description">Deskripsi usaha</label>
        <textarea id="description" name="description">{{ old('description', $partner->description) }}</textarea>
    </div>
    <button class="btn" type="submit">Simpan perubahan</button>
</form>

<form class="panel" method="POST" action="{{ route('partner.password') }}">
    @csrf @method('PUT')
    <h3>Ganti kata sandi</h3>
    <div class="field">
        <label for="current_password">Kata sandi saat ini</label>
        <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
    </div>
    <div class="row">
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
    <button class="btn dark" type="submit">Ubah kata sandi</button>
</form>
@endsection
