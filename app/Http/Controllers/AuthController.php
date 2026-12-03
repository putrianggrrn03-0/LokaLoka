<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Shop;
use App\Models\User;
use App\Services\GoogleService;
use App\Services\Notifier;
use App\Services\Security;
use App\Services\TwoFactor;
use App\Support\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        // ?next=/path: kembali ke halaman semula setelah masuk (hanya path lokal).
        $next = (string) $request->query('next', '');
        if ($next !== '' && str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_contains($next, '\\') && ! preg_match('/[\x00-\x1F]/', $next)) {
            session(['url.intended' => url($next)]);
        }

        return view('auth.login');
    }

    /** Hash palsu agar waktu respons sama baik email ada maupun tidak (mencegah penebakan email terdaftar). */
    private const DUMMY_HASH = '$2y$12$7shTBS4qqQOH2DZ09by4/.S59E3nibuNraiTvDW1nmgHijfZbx/ma';

    public function login(Request $request)
    {
        // Perangkap bot: kolom tersembunyi yang tidak diisi manusia.
        if ($request->filled('lk_trap')) {
            return back()->withInput($request->except(['password', 'password_confirmation', 'lk_trap']))->withErrors(['email' => 'Permintaan tidak dapat diproses. Muat ulang halaman (Ctrl+F5) lalu coba lagi.']);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $max = (int) config('lokaloka.security.login_max_attempts');
        $minutes = (int) config('lokaloka.security.login_lockout_minutes');
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $max)) {
            Security::record('login_locked', null, $request, 'Terlalu banyak percobaan', $credentials['email']);
            $wait = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Demi keamanan, coba lagi dalam {$wait} menit."]);
        }

        $user = User::where('email', $credentials['email'])->first();
        $valid = Hash::check($credentials['password'], $user?->password ?? self::DUMMY_HASH) && $user;

        if (! $valid) {
            RateLimiter::hit($key, $minutes * 60);
            Security::record('login_failed', $user, $request, null, $credentials['email']);
            $left = max(0, $max - RateLimiter::attempts($key));

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'.($left > 0 && $left <= 2 ? " Sisa percobaan: {$left}." : '')]);
        }

        if (! $user->is_active) {
            Security::record('login_blocked', $user, $request);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin Lokaloka untuk bantuan.']);
        }

        RateLimiter::clear($key);

        // Verifikasi 2 langkah: belum masuk sampai kode benar.
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('login.2fa');
        }

        return $this->finishLogin($request, $user, $request->boolean('remember'));
    }

    /** Tahap kedua login: kode aplikasi authenticator atau kode pemulihan. */
    public function showTwoFactor(Request $request)
    {
        abort_unless($this->pendingTwoFactorUser($request), 404);

        return view('auth.two-factor');
    }

    public function twoFactor(Request $request)
    {
        $user = $this->pendingTwoFactorUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi berakhir. Masuk lagi.']);
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $key = '2fa:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $wait = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors(['code' => "Terlalu banyak percobaan. Coba lagi dalam {$wait} menit."]);
        }

        $ok = false;
        $step = TwoFactor::verify((string) $user->two_factor_secret, $data['code'], $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
            $ok = true;
        } elseif (TwoFactor::consumeRecovery($user, $data['code'])) {
            $ok = true;
            Security::record('login_ok', $user, $request, 'Memakai kode pemulihan');
            Notifier::to($user, 'Kode pemulihan dipakai', 'Salah satu kode pemulihan 2FA Anda baru saja dipakai untuk masuk. Sisa: '.TwoFactor::recoveryLeft($user).'. Jika bukan Anda, ganti kata sandi sekarang.', route('security.show', [], false), 'security');
        }

        if (! $ok) {
            RateLimiter::hit($key, 300);
            Security::record('2fa_failed', $user, $request);

            return back()->withErrors(['code' => 'Kode tidak valid. Periksa jam perangkat Anda atau pakai kode pemulihan.']);
        }

        RateLimiter::clear($key);
        $remember = (bool) ($request->session()->get('login.2fa.remember'));
        $request->session()->forget('login.2fa');

        return $this->finishLogin($request, $user, $remember);
    }

    private function pendingTwoFactorUser(Request $request): ?User
    {
        $p = $request->session()->get('login.2fa');
        if (! is_array($p) || time() - ($p['at'] ?? 0) > 600) {
            $request->session()->forget('login.2fa');

            return null;
        }

        return User::find($p['id']);
    }

    public function finishLogin(Request $request, User $user, bool $remember)
    {
        Security::noticeIfNewDevice($user, $request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('sec_stamp', (string) $user->security_stamp);
        $user->forceFill(['last_login_at' => now()])->save();
        Security::record('login_ok', $user, $request);

        return redirect()->intended(route($user->homeRoute()));
    }

    /** Pendaftaran pembeli. */
    public function showRegister()
    {
        return view('auth.register');
    }

    /** Pendaftaran mitra (halaman terpisah dari pembeli). */
    public function showPartnerRegister(Request $request)
    {
        $type = $request->query('sebagai', 'seller');

        return view('auth.partner-register', [
            'selected' => array_key_exists($type, Partner::TYPES) ? $type : 'seller',
        ]);
    }

    public function register(Request $request)
    {
        if ($request->filled('lk_trap')) {
            return back()->withInput($request->except(['password', 'password_confirmation', 'lk_trap']))->withErrors(['email' => 'Permintaan tidak dapat diproses. Muat ulang halaman (Ctrl+F5) lalu coba lagi.']);
        }

        $roles = ['buyer', ...array_keys(Partner::TYPES)];

        // Verifikasi email lewat Google (bila diaktifkan): email dikunci ke akun Google yang terverifikasi.
        $google = GoogleService::verified();
        if (GoogleService::requiredForRegister() && ! $google) {
            return back()->withInput()->withErrors(['email' => 'Verifikasi email Anda dengan Google dulu sebelum mendaftar.']);
        }
        if ($google) {
            $request->merge(['email' => $google['email']]);
        }

        $data = $request->validate([
            'role' => ['required', Rule::in($roles)],
            'name' => ['required', 'string', 'max:120', new \App\Rules\NoLinks],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => Passwords::rules(),
            'phone' => ['nullable', 'string', 'max:30', 'required_unless:role,buyer'],
            'business_name' => ['nullable', 'string', 'max:150', 'required_unless:role,buyer', new \App\Rules\NoLinks],
            'city' => ['nullable', 'string', 'max:80', 'required_unless:role,buyer'],
            'province' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000', new \App\Rules\NoLinks],
        ]);

        $user = DB::transaction(function () use ($data, $google) {
            $isBuyer = $data['role'] === 'buyer';

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'] ?? null,
            ]);

            if ($google) {
                $user->forceFill(['email_verified_at' => now(), 'google_id' => $google['sub']])->save();
            }

            if (! $isBuyer) {
                $partner = Partner::create([
                    'user_id' => $user->id,
                    'type' => $data['role'],
                    'business_name' => $data['business_name'],
                    'contact_phone' => $data['phone'],
                    'city' => $data['city'],
                    'province' => $data['province'] ?? 'Sumatera Utara',
                    'address' => $data['address'] ?? null,
                    'description' => $data['description'] ?? null,
                    'status' => 'pending',
                ]);

                // Seller langsung mendapat toko; tampil publik setelah disetujui admin.
                if ($data['role'] === 'seller') {
                    Shop::create([
                        'partner_id' => $partner->id,
                        'name' => $data['business_name'],
                        'slug' => Str::slug($data['business_name']).'-'.Str::lower(Str::random(5)),
                        'description' => $data['description'] ?? null,
                        'city' => $data['city'],
                        'address' => $data['address'] ?? null,
                    ]);
                }
            }

            return $user;
        });

        if ($user->isPartner()) {
            Notifier::toAdmins('Pendaftaran mitra baru', $data['business_name'].' ('.(Partner::TYPES[$data['role']] ?? $data['role']).') menunggu verifikasi.', route('admin.partners.index', ['status' => 'pending'], false), 'partner');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('sec_stamp', (string) $user->security_stamp);
        Security::record('login_ok', $user, $request, 'Pendaftaran');
        $mailed = false;
        if ($google) {
            $request->session()->forget('google.verified');
        } else {
            $mailed = Security::sendVerification($user);
        }

        if (! $google) {
            return redirect()->route('verification.notice')->with($mailed ? 'success' : 'warning', $mailed
                ? 'Akun dibuat! Kami mengirim kode 6 digit ke '.$user->email.'. Masukkan kode itu untuk mengaktifkan akun.'
                : 'Akun dibuat, tetapi email belum terkirim. Tekan "Kirim ulang kode" di bawah.');
        }

        $message = $user->isPartner()
            ? 'Pendaftaran diterima. Lengkapi profil toko selagi tim kami memverifikasi data Anda.'
            : 'Selamat datang di Lokaloka! Akun Anda sudah siap.';

        return redirect()->route($user->homeRoute())->with('success', $message);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
