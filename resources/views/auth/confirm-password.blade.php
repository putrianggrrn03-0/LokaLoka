@extends('layouts.auth')
@section('title', 'Konfirmasi kata sandi')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            <span class="eyebrow">Area sensitif</span>
            <h1 style="font-size:2rem">Konfirmasi kata sandi</h1>
            <p class="muted">Tindakan ini menyangkut uang atau data akun pengguna. Masukkan kata sandi Anda sekali lagi untuk melanjutkan. Konfirmasi berlaku {{ (int) (config('auth.password_timeout') / 60) }} menit.</p>
            <form method="POST" action="{{ route('password.confirm.store') }}">
                @csrf
                <div class="field"><label for="password">Kata sandi</label><input id="password" type="password" name="password" required autofocus autocomplete="current-password"></div>
                <button class="btn lg block" type="submit">Konfirmasi</button>
            </form>
        </div>
    </div>
</div>
@endsection
