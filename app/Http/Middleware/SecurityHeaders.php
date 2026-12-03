<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan standar: anti-clickjacking, anti-sniffing, CSP (membatasi skrip/form ke sumber tepercaya), HSTS. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (config('lokaloka.security.csp')) {
            $h->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // Halaman memakai skrip kecil inline (hitung mundur, pengatur checkout), jadi 'unsafe-inline' dipertahankan.
                // Skrip dari domain lain tetap DIBLOKIR, ini yang menutup sebagian besar serangan injeksi/pencurian data.
                "script-src 'self' 'unsafe-inline'",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com data:",
                "img-src 'self' data: blob:",
                "connect-src 'self'",
                // Form hanya boleh dikirim ke situs ini atau Midtrans (redirect pembayaran).
                "form-action 'self' https://*.midtrans.com",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "object-src 'none'",
            ]));
        }

        if ($request->isSecure() && config('lokaloka.security.force_https')) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Halaman setelah login tidak boleh disimpan cache/riwayat bersama (tombol "kembali" setelah keluar).
        if ($request->user() && ! $h->has('Content-Disposition')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
