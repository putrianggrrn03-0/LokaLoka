@extends('layouts.auth')
@section('title', 'Verifikasi email')

@section('content')
<div class="auth">
    @include('auth._aside', ['variant' => $me->isPartner() ? 'partner' : 'buyer'])
    <div class="auth-main">
        <div class="auth-box">
            @foreach(['success' => 'ok', 'warning' => 'info', 'error' => 'bad'] as $k => $cls)
                @if(session($k))<div class="notice {{ $cls }}" style="margin:0 0 1rem"><span>{{ session($k) }}</span></div>@endif
            @endforeach
            @if ($errors->any())
                <div class="flash error" style="margin:0 0 1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            <span class="eyebrow">Langkah terakhir</span>
            <h1 style="font-size:2rem">Verifikasi email Anda</h1>
            <p class="muted">Kami mengirim kode 6 digit ke <b>{{ $me->email }}</b>. Masukkan kode itu di bawah. Kode berlaku {{ \App\Services\Security::CODE_TTL_MIN }} menit.</p>

            @if(session('dev_code'))
                <div class="notice info" style="margin:0 0 1rem"><span><b>Mode demo (email belum diatur):</b> kode Anda <b style="letter-spacing:.2em;font-size:1.1rem">{{ session('dev_code') }}</b>. Di server sungguhan, kode hanya dikirim lewat email.</span></div>
            @elseif(config('mail.default') === 'log')
                <div class="notice info" style="margin:0 0 1rem"><span>Mode email "log": kode ditulis ke <code>storage/logs/laravel.log</code>.</span></div>
            @endif

            <form method="POST" action="{{ route('verification.confirm') }}">
                @csrf
                <div class="field">
                    <label for="code">Kode 6 digit</label>
                    <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*" maxlength="6" style="letter-spacing:.35em;font-size:1.4rem;text-align:center">
                </div>
                <button class="btn lg block" type="submit">Verifikasi</button>
            </form>

            <form method="POST" action="{{ route('security.verify.resend') }}" style="margin-top:1rem">@csrf
                <button class="btn outline block" type="submit">Kirim ulang kode</button>
            </form>
            <p class="muted small center" style="margin:1.2rem 0 0">Tidak ada email? Cek folder Spam. Lokaloka tidak pernah meminta kode ini lewat chat atau telepon.</p>
            <form method="POST" action="{{ route('logout') }}" class="center" style="margin-top:.6rem">@csrf
                <button class="btn sm outline" type="submit" style="border:0">Keluar / pakai email lain</button>
            </form>
        </div>
    </div>
</div>
@endsection
