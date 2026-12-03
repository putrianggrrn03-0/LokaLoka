<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Peran yang diwajibkan (LOKALOKA_REQUIRE_2FA) diarahkan mengaktifkan 2FA sebelum memakai fitur lain. */
class EnsureTwoFactorSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $roles = (array) config('lokaloka.security.require_2fa');

        if ($user && $roles && in_array($user->role, $roles, true) && ! $user->hasTwoFactor()
            && ! $request->routeIs('security.*', 'logout', 'verification.*', 'password.confirm*')
            && $request->isMethod('GET')) {
            return redirect()->route('security.show')
                ->with('warning', 'Untuk keamanan, peran Anda wajib mengaktifkan verifikasi 2 langkah. Aktifkan di bawah ini untuk melanjutkan.');
        }

        return $next($request);
    }
}
