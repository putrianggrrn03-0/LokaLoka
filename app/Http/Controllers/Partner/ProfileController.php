<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Support\Uploads;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        abort_unless($user->partner, 403);

        return view('partner.profile.edit', ['user' => $user, 'partner' => $user->partner]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $partner = $user->partner;
        abort_unless($partner, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', new \App\Rules\NoLinks],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'business_name' => ['required', 'string', 'max:150', new \App\Rules\NoLinks],
            'contact_phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000', new \App\Rules\NoLinks],
        ]);

        $user->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'city' => $data['city']]);
        $user->avatar_path = Uploads::replace($request->file('avatar'), $user->avatar_path, 'avatars');
        $user->save();

        $partner->update([
            'business_name' => $data['business_name'],
            'contact_phone' => $data['contact_phone'],
            'city' => $data['city'],
            'province' => $data['province'],
            'address' => $data['address'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('partner.profile')->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => \App\Support\Passwords::rules(),
        ]);

        $request->user()->update(['password' => $data['password']]);
        \App\Services\Security::passwordChanged($request->user(), $request);

        return redirect()->route('partner.profile')->with('success', 'Kata sandi diperbarui.');
    }
}
