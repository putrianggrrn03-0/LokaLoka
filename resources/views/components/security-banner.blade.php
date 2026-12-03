@php
    $u = auth()->user();
    $needVerify = $u && ! $u->hasVerifiedEmail();
    $adminNo2fa = $u && $u->isAdmin() && ! $u->hasTwoFactor();
@endphp
@if($needVerify)
    <div class="sec-banner">
        <span>Email <b>{{ $u->email }}</b> belum diverifikasi.@if(config('lokaloka.security.require_verified_email')) Verifikasi diperlukan untuk checkout dan pencairan dana.@endif</span>
        <a href="{{ route('verification.notice') }}">Masukkan kode verifikasi</a>
    </div>
@endif
@if($adminNo2fa && ! request()->routeIs('security.*'))
    <div class="sec-banner">
        <span>Akun admin sangat sensitif. Aktifkan verifikasi 2 langkah agar tidak bisa dibobol lewat phishing.</span>
        <a href="{{ route('security.show') }}">Aktifkan sekarang</a>
    </div>
@endif
