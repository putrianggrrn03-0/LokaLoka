<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleService;
use App\Services\Security;
use App\Support\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleController extends Controller
{
    public function start(Request $request, string $mode)
    {
        abort_unless(in_array($mode, ['register', 'login', 'reset'], true) && GoogleService::enabled(), 404);

        $back = $request->query('kembali') === 'mitra' ? 'partner.register' : 'register';
        $state = Str::random(40);
        $request->session()->put('google.oauth', ['state' => $state, 'mode' => $mode, 'back' => $back, 'at' => time()]);

        return redirect()->away(app(GoogleService::class)->authUrl($state));
    }

    public function callback(Request $request, AuthController $auth)
    {
        $ctx = $request->session()->pull('google.oauth');
        $valid = is_array($ctx) && time() - ($ctx['at'] ?? 0) < 600
            && hash_equals((string) $ctx['state'], (string) $request->query('state'));

        if (! $valid) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi Google tidak valid atau kedaluwarsa. Ulangi dari awal.']);
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route($ctx['mode'] === 'register' ? $ctx['back'] : 'login')->withErrors(['email' => 'Verifikasi Google dibatalkan.']);
        }

        try {
            $g = app(GoogleService::class)->profileFromCode((string) $request->query('code'));
        } catch (\Throwable $e) {
            report($e);
            $msg = $e instanceof RuntimeException ? $e->getMessage() : 'Tidak bisa menghubungi Google. Coba lagi sebentar lagi.';

            return redirect()->route($ctx['mode'] === 'register' ? $ctx['back'] : 'login')->withErrors(['email' => $msg]);
        }

        $user = User::where('google_id', $g['sub'])->orWhere('email', $g['email'])->first();

        return match ($ctx['mode']) {
            'register' => $this->forRegister($request, $g, $user, $ctx['back']),
            'reset' => $this->forReset($request, $g, $user),
            default => $this->forLogin($request, $g, $user, $auth),
        };
    }

    private function forRegister(Request $request, array $g, ?User $user, string $back)
    {
        if ($user) {
            return redirect()->route('login')->withErrors(['email' => 'Email '.$g['email'].' sudah terdaftar. Silakan masuk, atau atur ulang kata sandi lewat Google.']);
        }
        $request->session()->put('google.verified', $g + ['at' => time()]);

        return redirect()->route($back)->with('success', 'Email '.$g['email'].' terverifikasi oleh Google. Lengkapi data pendaftaran di bawah.');
    }

    private function forLogin(Request $request, array $g, ?User $user, AuthController $auth)
    {
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Belum ada akun Lokaloka dengan email '.$g['email'].'. Daftar dulu dengan Google.']);
        }
        if (! $user->is_active) {
            Security::record('login_blocked', $user, $request, 'Google');

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin Lokaloka.']);
        }
        if ($user->google_id && $user->google_id !== $g['sub']) {
            return redirect()->route('login')->withErrors(['email' => 'Email ini terhubung dengan akun Google yang berbeda.']);
        }

        $user->forceFill(['google_id' => $g['sub'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => false, 'at' => time()]);

            return redirect()->route('login.2fa');
        }

        return $auth->finishLogin($request, $user, false);
    }

    private function forReset(Request $request, array $g, ?User $user)
    {
        if (! $user || ! $user->is_active) {
            return redirect()->route('password.request')->withErrors(['email' => 'Tidak ada akun aktif dengan email Google '.$g['email'].'.']);
        }
        $request->session()->put('reset.google', ['id' => $user->id, 'sub' => $g['sub'], 'at' => time()]);

        return redirect()->route('password.google');
    }

    public function resetForm(Request $request)
    {
        $user = $this->resetUser($request);
        abort_unless($user, 404);

        return view('auth.reset-google', ['email' => $user->email]);
    }

    public function resetStore(Request $request)
    {
        $user = $this->resetUser($request);
        if (! $user) {
            return redirect()->route('password.request')->withErrors(['email' => 'Sesi verifikasi berakhir. Ulangi lewat Google.']);
        }

        $data = $request->validate(['password' => Passwords::rules()]);

        $user->forceFill(['password' => $data['password'], 'google_id' => $user->google_id ?? $request->session()->get('reset.google.sub'), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        Security::passwordChanged($user, $request, 'password_reset');
        $request->session()->forget('reset.google');

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diganti lewat verifikasi Google. Silakan masuk.');
    }

    private function resetUser(Request $request): ?User
    {
        $r = $request->session()->get('reset.google');

        return is_array($r) && time() - ($r['at'] ?? 0) < 600 ? User::find($r['id']) : null;
    }
}
