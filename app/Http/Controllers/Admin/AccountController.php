<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Uploads;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        return view('admin.account.edit', [
            'user' => $user,
            'score' => \App\Support\ProfileScore::account($user, route('admin.account')),
            'activity' => \App\Models\AdminLog::where('admin_id', $user->id)->latest()->take(8)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        $user->avatar_path = Uploads::replace($request->file('avatar'), $user->avatar_path, 'avatars');
        $user->save();

        return redirect()->route('admin.account')->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => \App\Support\Passwords::rules(),
        ]);

        $request->user()->update(['password' => $data['password']]);
        \App\Services\Security::passwordChanged($request->user(), $request);

        return redirect()->route('admin.account')->with('success', 'Kata sandi diperbarui.');
    }
}
