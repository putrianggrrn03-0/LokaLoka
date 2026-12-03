<?php

namespace App\Http\Controllers;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Security;
use App\Services\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Pusat keamanan akun untuk semua peran: 2FA, kode anti-phishing, riwayat masuk, keluarkan perangkat lain, verifikasi email. */
class SecurityController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $request->session()->get('2fa.pending');

        return view('security.show', [
            'user' => $user,
            'events' => SecurityEvent::where('user_id', $user->id)->latest('created_at')->latest('id')->take(15)->get(),
            'pending' => $pending,
            'otpUri' => $pending ? TwoFactor::uri($user, $pending) : null,
            'secretSpaced' => $pending ? trim(chunk_split($pending, 4, ' ')) : null,
            'recoveryLeft' => $user->hasTwoFactor() ? TwoFactor::recoveryLeft($user) : 0,
            'required2fa' => in_array($user->role, (array) config('lokaloka.security.require_2fa'), true),
        ]);
    }

    public function phrase(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('random')) {
            $user->forceFill(['antiphishing_code' => User::newAntiphishingCode()])->save();

            return back()->with('success', 'Kode anti-phishing baru dibuat.');
        }

        $data = $request->validate([
            'antiphishing_code' => ['required', 'string', 'min:4', 'max:30', 'regex:/^[\pL\pN \-_]+$/u', new \App\Rules\NoLinks],
        ], ['antiphishing_code.regex' => 'Gunakan huruf, angka, spasi, atau tanda hubung saja.']);

        $user->forceFill(['antiphishing_code' => trim($data['antiphishing_code'])])->save();

        return back()->with('success', 'Kode anti-phishing disimpan. Mulai sekarang semua email resmi Lokaloka memuatnya.');
    }

    public function startTwoFactor(Request $request)
    {
        if ($request->user()->hasTwoFactor()) {
            return back();
        }
        $request->session()->put('2fa.pending', TwoFactor::newSecret());

        return redirect()->route('security.show');
    }

    public function enableTwoFactor(Request $request)
    {
        $user = $request->user();
        $secret = $request->session()->get('2fa.pending');
        if (! $secret) {
            return redirect()->route('security.show')->with('error', 'Mulai ulang pengaktifan 2FA.');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $step = TwoFactor::verify($secret, $data['code']);
        if ($step === null) {
            return back()->withErrors(['code' => 'Kode tidak cocok. Pastikan jam ponsel Anda akurat lalu coba kode terbaru.']);
        }

        [$plain, $hashes] = TwoFactor::newRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery' => json_encode($hashes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();
        $request->session()->forget('2fa.pending');
        Security::record('2fa_enabled', $user, $request);
        Notifier::to($user, 'Verifikasi 2 langkah aktif', 'Akun Anda kini dilindungi verifikasi 2 langkah.', route('security.show', [], false), 'security');

        return redirect()->route('security.show')->with('success', 'Verifikasi 2 langkah aktif.')->with('recovery_codes', $plain);
    }

    public function cancelTwoFactor(Request $request)
    {
        $request->session()->forget('2fa.pending');

        return redirect()->route('security.show');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        $request->validate(['current_password' => ['required', 'current_password']]);

        if (in_array($user->role, (array) config('lokaloka.security.require_2fa'), true)) {
            return back()->with('error', 'Peran Anda wajib memakai verifikasi 2 langkah, jadi tidak bisa dinonaktifkan.');
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        Security::record('2fa_disabled', $user, $request);
        Notifier::to($user, 'Verifikasi 2 langkah dimatikan', 'Verifikasi 2 langkah pada akun Anda dinonaktifkan. Jika bukan Anda, ganti kata sandi sekarang.', route('security.show', [], false), 'security');

        return back()->with('success', 'Verifikasi 2 langkah dinonaktifkan.');
    }

    public function regenerateRecovery(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 404);
        $request->validate(['current_password' => ['required', 'current_password']]);

        [$plain, $hashes] = TwoFactor::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery' => json_encode($hashes)])->save();

        return redirect()->route('security.show')->with('success', 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.')->with('recovery_codes', $plain);
    }

    public function logoutOthers(Request $request)
    {
        $user = $request->user();
        $request->validate(['current_password' => ['required', 'current_password']]);

        $request->session()->put('sec_stamp', $user->rotateSecurityStamp());
        Security::record('sessions_revoked', $user, $request);

        return back()->with('success', 'Semua perangkat lain sudah dikeluarkan. Perangkat ini tetap masuk.');
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return back();
        }

        if ($user->email_code_sent_at && $user->email_code_sent_at->diffInSeconds(now()) < Security::CODE_COOLDOWN_SEC) {
            $wait = (int) ceil(Security::CODE_COOLDOWN_SEC - $user->email_code_sent_at->diffInSeconds(now()));

            return redirect()->route('verification.notice')->with('error', "Tunggu {$wait} detik sebelum meminta kode baru.");
        }
        $key = 'verify-mail:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return redirect()->route('verification.notice')->with('error', 'Terlalu sering meminta kode. Coba lagi beberapa menit lagi.');
        }
        RateLimiter::hit($key, 600);

        $sent = Security::sendVerification($user);

        return redirect()->route('verification.notice')->with($sent ? 'success' : 'error', $sent ? 'Kode baru dikirim ke '.$user->email.'.' : 'Email gagal dikirim. Periksa pengaturan email server.');
    }

    public function notice(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRoute());
        }

        return view('auth.verify-email', ['me' => $user]);
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRoute());
        }

        $error = Security::checkCode($user, (string) $request->input('code'));
        if ($error) {
            return back()->withErrors(['code' => $error]);
        }
        Security::record('email_verified', $user, $request);

        return redirect()->route($user->homeRoute())->with('success', 'Email berhasil diverifikasi. Selamat datang di Lokaloka!');
    }

    /** Tautan bertanda tangan dari email. Boleh dibuka tanpa login. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
            Security::record('email_verified', $user, $request);
        }

        if ($request->user()) {
            return redirect()->route('security.show')->with('success', 'Email berhasil diverifikasi.');
        }

        return redirect()->route('login')->with('success', 'Email berhasil diverifikasi. Silakan masuk.');
    }
}
