@extends('layouts.account')
@section('title', 'Profil & Keamanan')

@section('account')
@php $me = auth()->user(); @endphp
<h1 class="page-title">Profil &amp; keamanan</h1>
<x-profile-score :score="$score" />

<form class="panel" method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" style="margin-bottom:1.2rem">
    @csrf @method('PUT')
    <h3>Data diri</h3>

    <div class="field">
        <label>Foto profil</label>
        <div class="upload-row">
            <x-avatar :src="$me->avatar_url" :name="$me->name" :size="72" />
            <div>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" style="max-width:320px">
                <div class="hint">JPG, PNG, atau WebP, maksimal 2 MB.</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="field">
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $me->name) }}" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" value="{{ $me->email }}" disabled>
        </div>
    </div>
    <div class="row">
        <div class="field">
            <label for="phone">No. telepon / WhatsApp</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone', $me->phone) }}">
        </div>
        <div class="field">
            <label for="city">Kota</label>
            <input id="city" type="text" name="city" value="{{ old('city', $me->city) }}">
        </div>
    </div>
    <div class="row">
        <div class="field">
            <label for="birth_date">Tanggal lahir</label>
            <input id="birth_date" type="date" name="birth_date" value="{{ old('birth_date', $me->birth_date?->format('Y-m-d')) }}" max="{{ now()->subDay()->format('Y-m-d') }}">
            @error('birth_date')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="gender">Jenis kelamin</label>
            <select id="gender" name="gender">
                <option value="">Tidak disebutkan</option>
                <option value="male" @selected(old('gender', $me->gender) === 'male')>Laki-laki</option>
                <option value="female" @selected(old('gender', $me->gender) === 'female')>Perempuan</option>
            </select>
        </div>
    </div>
    <button class="btn" type="submit">Simpan profil</button>
</form>

<form class="panel" method="POST" action="{{ route('account.password') }}">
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
