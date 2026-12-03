<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class Security
{
    public static function device(?string $ua): string
    {
        return substr(sha1((string) $ua), 0, 16);
    }

    /** Catat kejadian keamanan. Tidak pernah melempar error. */
    public static function record(string $type, ?User $user = null, ?Request $request = null, ?string $detail = null, ?string $email = null): void
    {
        try {
            $request ??= request();
            $ua = (string) $request->userAgent();
            SecurityEvent::create([
                'user_id' => $user?->id,
                'type' => $type,
                'email' => $email ?? $user?->email,
                'ip' => $request->ip(),
                'device' => self::device($ua),
                'user_agent' => mb_substr($ua, 0, 250),
                'detail' => $detail ? mb_substr($detail, 0, 250) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Catatan keamanan gagal disimpan: '.$e->getMessage());
        }
    }

    /** Beri tahu pemilik akun bila login terjadi dari perangkat yang belum pernah dipakai. */
    public static function noticeIfNewDevice(User $user, Request $request): void
    {
        try {
            $device = self::device((string) $request->userAgent());
            $seenBefore = SecurityEvent::where('user_id', $user->id)->where('type', 'login_ok')->exists();
            $known = SecurityEvent::where('user_id', $user->id)->where('type', 'login_ok')->where('device', $device)->exists();
            if ($seenBefore && ! $known) {
                Notifier::to($user, 'Masuk dari perangkat baru',
                    'Akun Anda baru saja dipakai masuk dari perangkat/peramban baru (IP '.$request->ip().'). Jika itu bukan Anda, segera ganti kata sandi dan pilih "Keluarkan semua perangkat lain".',
                    route('security.show', [], false), 'security');
            }
        } catch (\Throwable $e) {
            Log::warning('Cek perangkat baru gagal: '.$e->getMessage());
        }
    }

    /** Email biasa dengan kode anti-phishing dan peringatan standar. */
    public static function mail(User $user, string $subject, string $body): bool
    {
        $text = $body."\n\n"
            ."Kode anti-phishing Anda: {$user->antiphishing_code}\n"
            ."Email resmi Lokaloka selalu memuat kode ini. Jika tidak ada, jangan klik tautannya.\n"
            ."Lokaloka tidak pernah meminta kata sandi, kode OTP, atau kode pemulihan lewat email, WhatsApp, atau telepon.\n\n— Lokaloka";
        try {
            Mail::raw($text, fn ($m) => $m->to($user->email)->subject($subject.' · Lokaloka'));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public const CODE_TTL_MIN = 15;
    public const CODE_COOLDOWN_SEC = 60;
    public const CODE_MAX_ATTEMPTS = 5;

    private static function codeHash(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->id.'|'.$code, (string) config('app.key'));
    }

    /** Buat kode 6 digit, simpan hash-nya, lalu kirim lewat email (beserta tautan cadangan). */
    public static function sendVerification(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill([
            'email_code' => self::codeHash($user, $code),
            'email_code_expires_at' => now()->addMinutes(self::CODE_TTL_MIN),
            'email_code_sent_at' => now(),
            'email_code_attempts' => 0,
        ])->save();

        $link = URL::temporarySignedRoute('verification.verify', now()->addHours(24), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $ttl = self::CODE_TTL_MIN;

        $sent = self::mail($user, 'Kode verifikasi email', "Halo {$user->name},\n\nKode verifikasi email Anda:\n\n    {$code}\n\nMasukkan kode ini di halaman verifikasi (berlaku {$ttl} menit). Jangan bagikan kode ini kepada siapa pun.\n\nAtau buka tautan ini (berlaku 24 jam):\n{$link}\n\nJika Anda tidak mendaftar di Lokaloka, abaikan email ini.");

        // Mode demo: bila email hanya ditulis ke log, tampilkan kode di halaman agar tetap bisa dicoba.
        if ($sent && in_array(config('mail.default'), ['log', 'array'], true)) {
            session()->flash('dev_code', $code);
        }

        return $sent;
    }

    /** Cek kode yang diketik pengguna. Mengembalikan null bila benar, atau pesan galat. */
    public static function checkCode(User $user, string $input): ?string
    {
        $input = preg_replace('/\D/', '', $input) ?? '';
        if (! $user->email_code || ! $user->email_code_expires_at || $user->email_code_expires_at->isPast()) {
            return 'Kode sudah kedaluwarsa atau belum dikirim. Minta kode baru.';
        }
        if ($user->email_code_attempts >= self::CODE_MAX_ATTEMPTS) {
            return 'Terlalu banyak percobaan salah. Minta kode baru.';
        }
        if (strlen($input) !== 6 || ! hash_equals($user->email_code, self::codeHash($user, $input))) {
            $user->forceFill(['email_code_attempts' => $user->email_code_attempts + 1])->save();
            $left = max(0, self::CODE_MAX_ATTEMPTS - $user->email_code_attempts);

            return 'Kode salah. Sisa percobaan: '.$left.'.';
        }
        $user->forceFill(['email_verified_at' => now(), 'email_code' => null, 'email_code_expires_at' => null, 'email_code_attempts' => 0])->save();

        return null;
    }

    public static function mustVerify(?User $user): bool
    {
        return config('lokaloka.security.require_verified_email') && $user && ! $user->hasVerifiedEmail();
    }

    /** Dipanggil setelah kata sandi berubah: akhiri sesi lain, catat, dan beri tahu pemilik akun. */
    public static function passwordChanged(User $user, Request $request, string $type = 'password_changed'): void
    {
        $user->forceFill(['password_changed_at' => now()])->save();
        $stamp = $user->rotateSecurityStamp();
        if ($request->hasSession() && $request->user()?->is($user)) {
            $request->session()->put('sec_stamp', $stamp);
        }
        self::record($type, $user, $request);
        Notifier::to($user, 'Kata sandi akun diubah', 'Kata sandi akun Anda baru saja diubah dan semua perangkat lain dikeluarkan. Jika bukan Anda, hubungi admin Lokaloka segera.', route('security.show', [], false), 'security');
    }
}
