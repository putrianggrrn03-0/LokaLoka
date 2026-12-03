<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Menolak tautan/URL dan ajakan pindah ke aplikasi lain pada teks buatan pengguna.
 * Ini menutup celah phishing (tautan palsu di deskripsi produk, ulasan, pesan) dan transaksi di luar platform.
 */
class NoLinks implements ValidationRule
{
    public static function contains(string $text): bool
    {
        // Samarkan upaya mengelabui filter: zero-width, "(dot)", "[.]", spasi di sekitar titik.
        $t = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text) ?? $text;
        $t = mb_strtolower($t);
        $t = preg_replace('/\s*[\(\[\{]\s*(dot|titik)\s*[\)\]\}]\s*/u', '.', $t) ?? $t;
        $t = preg_replace('/\s*[\[\(]\.[\]\)]\s*/u', '.', $t) ?? $t;
        $t = preg_replace('/(?<=[a-z0-9])\s+\.\s*(?=(com|net|org|id|co|xyz|info|biz|link|me|io|cc|top|site|shop|store|online|vip|click|app)\b)/u', '.', $t) ?? $t;

        $patterns = [
            '#(https?|ftp)\s*:\s*//#u',
            '#h\s*t\s*t\s*p\s*s?\s*:\s*/\s*/#u',
            '#\b[a-z0-9-]+\s+(dot|titik)\s+(com|net|org|id|co|xyz|info|biz|link|me|io|cc|top|site|shop|store|online|vip|click|app)\b#u',
            '#\bwww\s*\.#u',
            '#\b[a-z0-9][a-z0-9-]*\.(com|net|org|id|co|xyz|info|biz|link|me|io|cc|top|site|shop|store|online|vip|click|app|ly|gl|gg)\b(?![a-z0-9])#u',
            '#\b(wa\.me|t\.me|bit\.ly|tinyurl|s\.id|linktr\.ee|line\.me|api\.whatsapp|chat\.whatsapp|telegram\.me|instagram\.com|facebook\.com|tiktok\.com)#u',
            '#[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}#u', // email
        ];

        foreach ($patterns as $p) {
            if (preg_match($p, $t)) {
                return true;
            }
        }

        return false;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $value !== '' && self::contains($value)) {
            $fail('Kolom :attribute tidak boleh memuat tautan, alamat situs, atau email. Demi keamanan, semua komunikasi dan pembayaran dilakukan di dalam Lokaloka.');
        }
    }
}
