@extends('layouts.auth')
@section('title', 'Atur ulang kata sandi')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <span class="eyebrow">Akun</span>
            <h1 style="font-size:2rem">Buat kata sandi baru</h1>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required></div>
                <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"><div class="hint">Minimal 8 karakter, kombinasi huruf dan angka.</div></div>
                <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
                <button class="btn lg block" type="submit">Simpan kata sandi</button>
            </form>
        </div>
    </div>
</div>
@endsection
