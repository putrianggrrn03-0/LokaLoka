@extends('layouts.auth')
@section('title', 'Daftar')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <span class="eyebrow">Bergabung</span>
            <h1 style="font-size:2rem">Buat akun Lokaloka</h1>
            <p class="muted">Gratis dan hanya butuh satu menit.</p>

            @php $gv = \App\Services\GoogleService::verified(); $greq = \App\Services\GoogleService::requiredForRegister(); @endphp
            @if(\App\Services\GoogleService::enabled())
                @if($gv)
                    <div class="notice" style="margin-bottom:1rem"><x-icon name="check" :size="18" /><span>Email <b>{{ $gv['email'] }}</b> terverifikasi Google.</span></div>
                @else
                    <div style="margin-bottom:1rem">
                        @include('auth._google', ['mode' => 'register', 'label' => 'Verifikasi email dengan Google'])
                        @if($greq)<p class="muted small" style="margin:.5rem 0 0">Demi keamanan, pendaftaran memerlukan verifikasi email lewat Google.</p>@endif
                    </div>
                @endif
            @endif
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
@include('auth._hp')
                <input type="hidden" name="role" value="buyer">

                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ $gv['email'] ?? old('email') }}" required @readonly((bool) $gv)>
                </div>
                <div class="field">
                    <label for="phone">No. WhatsApp (opsional)</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}">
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
                <button class="btn lg block" type="submit" @disabled($greq && ! $gv)>Buat akun</button>
            </form>

            <p class="muted small center" style="margin:1.4rem 0 .3rem">Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--primary);font-weight:600">Masuk</a></p>
            <p class="muted small center" style="margin:0">Punya usaha? <a href="{{ route('partner.register') }}" style="color:var(--primary);font-weight:600">Mulai berjualan</a></p>
        </div>
    </div>
</div>
@endsection
