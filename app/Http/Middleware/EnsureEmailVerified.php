<?php

namespace App\Http\Middleware;

use App\Services\Security;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Aktif hanya bila LOKALOKA_REQUIRE_VERIFIED_EMAIL=true. Dipakai pada checkout dan pencairan dana. */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Security::mustVerify($request->user())) {
            return redirect()->route('verification.notice')
                ->with('warning', 'Verifikasi email Anda dulu untuk melanjutkan. Masukkan kode 6 digit yang dikirim ke '.$request->user()->email.'.');
        }

        return $next($request);
    }
}
