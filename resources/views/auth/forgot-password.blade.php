@extends('layouts.auth')
@section('title', 'Lupa kata sandi')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            <x-back :href="route('login')" label="Kembali ke halaman masuk" />
            @foreach (['success', 'warning', 'error'] as $type)
                @if (session($type))<div class="flash {{ $type }}" style="margin:0 0 1rem">{{ session($type) }}</div>@endif
            @endforeach
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <span class="eyebrow">Akun</span>
            <h1 style="font-size:2rem">Lupa kata sandi?</h1>
            <p class="muted">Masukkan email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.</p>

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                @include('auth._hp')
                <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
                <button class="btn lg block" type="submit">Kirim tautan</button>
            </form>
            @if(\App\Services\GoogleService::enabled())
                <p class="muted small center" style="margin:1rem 0 .6rem">atau, tanpa menunggu email</p>
                @include('auth._google', ['mode' => 'reset', 'label' => 'Atur ulang lewat verifikasi Google'])
                <p class="muted small center" style="margin:.6rem 0 0">Gunakan akun Google dengan email yang sama seperti akun Lokaloka Anda.</p>
            @endif
        </div>
    </div>
</div>
@endsection
