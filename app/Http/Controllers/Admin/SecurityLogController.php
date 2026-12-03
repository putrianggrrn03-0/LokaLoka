<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;

class SecurityLogController extends Controller
{
    public function index(Request $request)
    {
        $type = (string) $request->query('jenis', '');
        $q = trim((string) $request->query('q', ''));

        $events = SecurityEvent::with('user')->latest('created_at')->latest('id')
            ->when(array_key_exists($type, SecurityEvent::TYPES), fn ($qb) => $qb->where('type', $type))
            ->when($q !== '', fn ($qb) => $qb->where(fn ($w) => $w->where('email', 'like', "%{$q}%")->orWhere('ip', 'like', "%{$q}%")))
            ->paginate(30)->withQueryString();

        return view('admin.security.index', [
            'events' => $events,
            'type' => $type,
            'search' => $q,
            'failed24' => SecurityEvent::whereIn('type', ['login_failed', 'login_locked', '2fa_failed'])->where('created_at', '>=', now()->subDay())->count(),
            'withTwoFactor' => User::whereNotNull('two_factor_confirmed_at')->count(),
            'adminsNo2fa' => User::where('role', 'admin')->whereNull('two_factor_confirmed_at')->count(),
        ]);
    }

    /** Bantu pengguna yang kehilangan ponsel/kode pemulihan. */
    public function resetTwoFactor(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'Ubah 2FA akun sendiri di menu Keamanan akun.');

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        $user->rotateSecurityStamp();

        \App\Services\Security::record('2fa_reset', $user, $request, 'Direset oleh '.$request->user()->email);
        AdminLog::record('user.2fa_reset', "Mereset verifikasi 2 langkah {$user->name} ({$user->email})", 'user', $user->id);
        Notifier::to($user, '2FA akun Anda direset admin', 'Verifikasi 2 langkah pada akun Anda direset oleh admin Lokaloka dan semua perangkat dikeluarkan. Aktifkan kembali setelah masuk.', route('security.show', [], false), 'security');

        return back()->with('success', 'Verifikasi 2 langkah pengguna direset dan semua sesinya dikeluarkan.');
    }
}
