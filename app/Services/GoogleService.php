<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** OAuth 2.0 / OpenID Connect Google (alur authorization code), tanpa paket tambahan. */
class GoogleService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';

    public static function enabled(): bool
    {
        return filled(config('lokaloka.google.client_id')) && filled(config('lokaloka.google.client_secret'));
    }

    public static function requiredForRegister(): bool
    {
        return self::enabled() && (bool) config('lokaloka.google.required_register');
    }

    /** Alamat yang harus didaftarkan di Google Cloud Console (Authorized redirect URIs). */
    public static function redirectUri(): string
    {
        return rtrim((string) config('app.url'), '/').'/google/callback';
    }

    /** Hasil verifikasi Google yang masih berlaku di sesi pendaftaran, atau null. */
    public static function verified(): ?array
    {
        $g = session('google.verified');

        return is_array($g) && time() - ($g['at'] ?? 0) < 1800 ? $g : null;
    }

    public function authUrl(string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('lokaloka.google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    /**
     * Tukar kode dengan token, lalu validasi id_token lewat endpoint resmi Google.
     *
     * @return array{email: string, name: string, sub: string}
     */
    public function profileFromCode(string $code): array
    {
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('lokaloka.google.client_id'),
            'client_secret' => config('lokaloka.google.client_secret'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (! $token->successful() || ! $token->json('id_token')) {
            throw new RuntimeException('Google menolak permintaan (kode tidak valid atau pengaturan OAuth belum cocok).');
        }

        $info = Http::timeout(15)->get(self::TOKENINFO_URL, ['id_token' => $token->json('id_token')]);
        if (! $info->successful()) {
            throw new RuntimeException('Token Google tidak dapat divalidasi.');
        }

        $d = $info->json();
        $iss = $d['iss'] ?? '';
        $verified = filter_var($d['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (($d['aud'] ?? null) !== config('lokaloka.google.client_id')
            || ! in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)
            || (int) ($d['exp'] ?? 0) < time()
            || empty($d['email']) || empty($d['sub']) || ! $verified) {
            throw new RuntimeException('Akun Google belum memiliki email yang terverifikasi.');
        }

        return ['email' => strtolower($d['email']), 'name' => (string) ($d['name'] ?? ''), 'sub' => (string) $d['sub']];
    }
}
