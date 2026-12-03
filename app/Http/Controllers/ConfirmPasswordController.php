<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Konfirmasi ulang kata sandi sebelum aksi sensitif (transfer dana, refund, reset akun). */
class ConfirmPasswordController extends Controller
{
    public function show()
    {
        return view('auth.confirm-password');
    }

    public function store(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Kata sandi tidak cocok.']);
        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route($request->user()->homeRoute()));
    }
}
