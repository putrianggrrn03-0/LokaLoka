<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengakhiri sesi lama setelah kata sandi diganti / "keluarkan semua perangkat" / akun direset admin.
 * Setiap sesi membawa stempel; bila berbeda dari stempel di akun, sesi dianggap kedaluwarsa.
 */
class EnsureSessionFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->hasSession()) {
            $stamp = (string) $user->security_stamp;
            $mine = $request->session()->get('sec_stamp');

            if ($mine === null) {
                $request->session()->put('sec_stamp', $stamp);
            } elseif (! hash_equals($stamp, (string) $mine)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('warning', 'Sesi Anda berakhir karena ada perubahan keamanan pada akun. Silakan masuk lagi.');
            }
        }

        return $next($request);
    }
}
