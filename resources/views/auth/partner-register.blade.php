@extends('layouts.auth')
@section('title', 'Daftar Mitra')

@section('content')
@php
    $current = old('role', $selected);
    $icons = ['seller' => 'store', 'logistics' => 'truck'];
@endphp
<div class="auth">
    @include('auth._aside', ['variant' => 'partner'])
    <div class="auth-main">
        <div class="auth-box">
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <span class="eyebrow">Pendaftaran mitra</span>
            <h1 style="font-size:2rem">Mulai berjualan di Lokaloka</h1>
            <p class="muted">Data usaha Anda akan ditinjau tim Lokaloka sebelum toko tampil di katalog.</p>

            @php $gv = \App\Services\GoogleService::verified(); $greq = \App\Services\GoogleService::requiredForRegister(); @endphp
            @if(\App\Services\GoogleService::enabled())
                @if($gv)
                    <div class="notice" style="margin-bottom:1rem"><x-icon name="check" :size="18" /><span>Email <b>{{ $gv['email'] }}</b> terverifikasi Google.</span></div>
                @else
                    <div style="margin-bottom:1rem">
                        @include('auth._google', ['mode' => 'register', 'back' => 'mitra', 'label' => 'Verifikasi email dengan Google'])
                        @if($greq)<p class="muted small" style="margin:.5rem 0 0">Demi keamanan, pendaftaran memerlukan verifikasi email lewat Google.</p>@endif
                    </div>
                @endif
            @endif
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
@include('auth._hp')

                <div class="field">
                    <label>Jenis mitra</label>
                    <div class="role-grid">
                        @foreach(\App\Models\Partner::TYPES as $key => $label)
                            <label class="role-opt">
                                <input type="radio" name="role" value="{{ $key }}" @checked($current === $key)>
                                <span><x-icon :name="$icons[$key]" :size="20" /><i style="font-style:normal;display:block"><b>{{ $label }}</b>{{ \App\Models\Partner::TYPE_HINTS[$key] }}</i></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <h3 style="margin-top:1.4rem">Data usaha</h3>
                <div class="field">
                    <label for="business_name">Nama usaha / toko</label>
                    <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" required>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="phone">No. WhatsApp / telepon</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone') }}" required>
                    </div>
                    <div class="field">
                        <label for="city">Kota / kabupaten</label>
                        <input id="city" type="text" name="city" value="{{ old('city') }}" placeholder="mis. Medan" required>
                    </div>
                </div>
                <div class="field">
                    <label for="province">Provinsi</label>
                    <input id="province" type="text" name="province" list="province-list" value="{{ old('province', 'Sumatera Utara') }}" required>
                    <datalist id="province-list">@foreach(\App\Models\Partner::PROVINCES as $pv)<option value="{{ $pv }}">@endforeach</datalist>
                </div>
                <div class="field">
                    <label for="address">Alamat usaha (opsional)</label>
                    <input id="address" type="text" name="address" value="{{ old('address') }}">
                </div>
                <div class="field">
                    <label for="description">Ceritakan singkat usaha Anda (opsional)</label>
                    <textarea id="description" name="description">{{ old('description') }}</textarea>
                </div>

                <h3 style="margin-top:1.4rem">Akun pemilik</h3>
                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ $gv['email'] ?? old('email') }}" required @readonly((bool) $gv)>
                </div>
                <div class="row">
                    <div class="field">
                        <label for="password">Kata sandi</label>
                        <input id="password" type="password" name="password" required minlength="8">
                        <div class="hint">Minimal 8 karakter, kombinasi huruf dan angka.</div>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Ulangi kata sandi</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required>
                    </div>
                </div>

                <button class="btn lg block" type="submit" @disabled($greq && ! $gv)>Daftarkan usaha</button>
            </form>

            <p class="muted small center" style="margin:1.4rem 0 0">Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--primary);font-weight:600">Masuk</a></p>
        </div>
    </div>
</div>
@endsection
