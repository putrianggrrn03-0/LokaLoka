<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class Passwords
{
    /** Kata sandi yang terlalu umum (sering muncul di kebocoran data). */
    private const COMMON = ['password', 'password1', 'password123', '12345678', '123456789', '1234567890', 'qwerty123', 'qwertyuiop', 'iloveyou', 'admin123', 'abc12345', 'kata sandi', 'katasandi123', 'lokaloka123', 'indonesia123', 'medan12345', 'sandi12345', 'passw0rd', 'welcome123', 'letmein123'];

    /** Aturan kata sandi baru: min 8, huruf + angka, bukan kata sandi umum, dan harus dikonfirmasi. */
    public static function rules(bool $confirmed = true): array
    {
        $rules = [
            'required', 'string', 'max:128',
            Password::min(8)->letters()->numbers(),
            function (string $attribute, mixed $value, \Closure $fail) {
                if (in_array(strtolower((string) $value), self::COMMON, true)) {
                    $fail('Kata sandi terlalu umum dan mudah ditebak. Gunakan kombinasi yang lebih unik.');
                }
            },
        ];
        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
