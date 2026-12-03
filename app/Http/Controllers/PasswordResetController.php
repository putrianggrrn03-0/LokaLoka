<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    /** Selalu menjawab sama agar tidak bisa dipakai menebak email yang terdaftar. */
    public function email(Request $request)
    {
        if ($request->filled('lk_trap')) {
            return back()->withInput($request->except(['password', 'password_confirmation', 'lk_trap']))->withErrors(['email' => 'Permintaan tidak dapat diproses. Muat ulang halaman (Ctrl+F5) lalu coba lagi.']);
        }

        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);

        try {
            Password::sendResetLink($data);
        } catch (\Throwable $e) {
            report($e); // mis. pengaturan email belum benar
        }

        return back()->with('success', 'Jika email terdaftar, tautan pengaturan ulang kata sandi sudah dikirim. Periksa kotak masuk Anda.');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => \App\Support\Passwords::rules(),
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            \App\Services\Security::passwordChanged($user, request(), 'password_reset');
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diganti. Silakan masuk.');
    }
}
