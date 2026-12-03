@extends('layouts.auth')
@section('title', 'Verifikasi 2 langkah')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            <span class="eyebrow">Langkah kedua</span>
            <h1 style="font-size:2rem">Verifikasi 2 langkah</h1>
            <p class="muted">Buka aplikasi authenticator di ponsel Anda dan masukkan kode 6 digit untuk Lokaloka. Tidak punya ponsel? Pakai salah satu kode pemulihan.</p>

            <form method="POST" action="{{ route('login.2fa.verify') }}">
                @csrf
                <div class="field">
                    <label for="code">Kode 6 digit atau kode pemulihan</label>
                    <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" inputmode="text" maxlength="20" style="letter-spacing:.2em;font-size:1.2rem">
                </div>
                <button class="btn lg block" type="submit">Verifikasi &amp; masuk</button>
            </form>
            <p class="muted small center" style="margin:1.2rem 0 0">Lokaloka tidak pernah meminta kode ini lewat chat, telepon, atau email.</p>
            <p class="small center" style="margin:.6rem 0 0"><a href="{{ route('login') }}" style="color:var(--primary);font-weight:600">Batal, kembali ke halaman masuk</a></p>
        </div>
    </div>
</div>
@endsection
