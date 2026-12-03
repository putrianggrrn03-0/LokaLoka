@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @foreach (['success', 'warning', 'error'] as $type)
                @if (session($type))<div class="flash {{ $type }}" style="margin:0 0 1rem">{{ session($type) }}</div>@endif
            @endforeach
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <span class="eyebrow">Selamat datang kembali</span>
            <h1 style="font-size:2rem">Masuk ke Lokaloka</h1>
            <p class="muted">Masuk untuk berbelanja atau mengelola akun Anda.</p>

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                @include('auth._hp')
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <p class="small" style="margin:-.5rem 0 1rem;text-align:right"><a href="{{ route('password.request') }}" style="color:var(--primary);font-weight:600">Lupa kata sandi?</a></p>
                <div class="field check">
                    <input id="remember" type="checkbox" name="remember" value="1">
                    <label for="remember" style="margin:0;font-weight:400">Ingat saya</label>
                </div>
                <button class="btn lg block" type="submit">Masuk</button>
            </form>
            @if(\App\Services\GoogleService::enabled())
                <p class="muted small center" style="margin:1rem 0 .6rem">atau</p>
                @include('auth._google', ['mode' => 'login', 'label' => 'Masuk dengan Google'])
            @endif

            <p class="muted small center" style="margin:1.4rem 0 .3rem">Belum punya akun? <a href="{{ route('register') }}" style="color:var(--primary);font-weight:600">Daftar sekarang</a></p>
            <p class="muted small center" style="margin:0">Punya usaha? <a href="{{ route('partner.register') }}" style="color:var(--primary);font-weight:600">Mulai berjualan</a></p>
        </div>
    </div>
</div>
@endsection
