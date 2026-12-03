<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

/** Verifikasi 2 langkah TOTP (RFC 6238), kompatibel dengan Google Authenticator, Authy, Microsoft Authenticator, dll. */
class TwoFactor
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32) ?? '');
        $bits = '';
        foreach (str_split($b32) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    public static function code(string $secret, int $step, int $digits = 6): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0, $step), self::base32Decode($secret), true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | ((ord($hash[$o + 1]) & 0xFF) << 16) | ((ord($hash[$o + 2]) & 0xFF) << 8) | (ord($hash[$o + 3]) & 0xFF);

        return str_pad((string) ($n % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    /** Mengembalikan langkah waktu yang cocok (untuk mencegah pemakaian ulang kode), atau null. */
    public static function verify(string $secret, string $input, ?int $lastStep = null, ?int $now = null): ?int
    {
        $input = preg_replace('/\s+/', '', $input) ?? '';
        if (! preg_match('/^\d{6}$/', $input)) {
            return null;
        }
        $current = intdiv($now ?? time(), 30);
        for ($i = -1; $i <= 1; $i++) {
            $step = $current + $i;
            if ($lastStep !== null && $step <= $lastStep) {
                continue;
            }
            if (hash_equals(self::code($secret, $step), $input)) {
                return $step;
            }
        }

        return null;
    }

    public static function uri(User $user, string $secret): string
    {
        $issuer = rawurlencode(config('app.name', 'Lokaloka'));

        return 'otpauth://totp/'.$issuer.':'.rawurlencode($user->email).'?secret='.$secret.'&issuer='.$issuer.'&digits=6&period=30';
    }

    /** @return array{0: string[], 1: string[]} [kode tampil sekali, hash untuk disimpan] */
    public static function newRecoveryCodes(int $n = 8): array
    {
        $plain = [];
        $hashes = [];
        for ($i = 0; $i < $n; $i++) {
            $c = strtoupper(bin2hex(random_bytes(6)));
            $c = substr($c, 0, 4).'-'.substr($c, 4, 4).'-'.substr($c, 8, 4);
            $plain[] = $c;
            $hashes[] = hash('sha256', $c);
        }

        return [$plain, $hashes];
    }

    /** Pakai satu kode pemulihan; true bila valid (kode langsung dihanguskan). */
    public static function consumeRecovery(User $user, string $input): bool
    {
        $input = strtoupper(trim($input));
        if (! preg_match('/^[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', $input)) {
            return false;
        }
        $hashes = json_decode((string) $user->two_factor_recovery, true) ?: [];
        $h = hash('sha256', $input);
        foreach ($hashes as $i => $stored) {
            if (hash_equals($stored, $h)) {
                unset($hashes[$i]);
                $user->forceFill(['two_factor_recovery' => json_encode(array_values($hashes))])->save();

                return true;
            }
        }

        return false;
    }

    public static function recoveryLeft(User $user): int
    {
        return count(json_decode((string) $user->two_factor_recovery, true) ?: []);
    }
}
