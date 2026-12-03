<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $partner = $request->user()?->partner;

        if (! $partner || ! $partner->isApproved()) {
            return redirect()
                ->route('partner.dashboard')
                ->with('warning', 'Fitur ini aktif setelah akun mitra Anda disetujui admin.');
        }

        return $next($request);
    }
}
