<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Support\Uploads;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.index', [
            'counts' => $user->orders()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'recent' => $user->orders()->with(['shop', 'items'])->latest()->take(3)->get(),
            'wishCount' => $user->wishlist()->count(),
            'addressCount' => $user->addresses()->count(),
            'score' => \App\Support\ProfileScore::buyer($user),
        ]);
    }

    public function profile()
    {
        return view('account.profile', ['score' => \App\Support\ProfileScore::buyer(auth()->user())]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1920-01-01'],
            'gender' => ['nullable', 'in:male,female'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            'gender' => $data['gender'] ?? null,
        ]);
        $user->avatar_path = Uploads::replace($request->file('avatar'), $user->avatar_path, 'avatars');
        $user->save();

        return redirect()->route('account.profile')->with('success', 'Profil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => \App\Support\Passwords::rules(),
        ]);

        $request->user()->update(['password' => $data['password']]);
        \App\Services\Security::passwordChanged($request->user(), $request);

        return redirect()->route('account.profile')->with('success', 'Kata sandi diperbarui.');
    }

    /** Ulasan yang sudah ditulis dan produk yang menunggu ulasan. */
    public function reviews(Request $request)
    {
        $user = $request->user();
        $written = $user->reviews()->with('product.shop')->latest()->get();
        $doneKeys = $written->map(fn ($r) => $r->order_id.'-'.$r->product_id)->all();

        $pending = $user->orders()->where('status', 'completed')->with('items')->latest()->get()
            ->flatMap(fn ($order) => $order->items->map(fn ($item) => (object) ['order' => $order, 'item' => $item]))
            ->filter(fn ($row) => $row->item->product_id && ! in_array($row->order->id.'-'.$row->item->product_id, $doneKeys, true))
            ->values();

        return view('account.reviews', compact('written', 'pending'));
    }
}
