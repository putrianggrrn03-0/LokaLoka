<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Support\Uploads;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    private function shop()
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return $shop;
    }

    public function edit()
    {
        $shop = $this->shop();

        return view('partner.shop.edit', ['shop' => $shop, 'score' => \App\Support\ProfileScore::shop($shop)]);
    }

    public function update(Request $request)
    {
        $shop = $this->shop();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', new \App\Rules\NoLinks],
            'tagline' => ['nullable', 'string', 'max:160', new \App\Rules\NoLinks],
            'description' => ['nullable', 'string', 'max:2000', new \App\Rules\NoLinks],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_hours' => ['nullable', 'string', 'max:120', new \App\Rules\NoLinks],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'whatsapp' => ['nullable', 'string', 'regex:/^[0-9+\- ]{8,20}$/'],
            'shipping_cost' => ['required', 'integer', 'min:0', 'max:1000000'],
            'ship_mode' => ['required', 'in:distance,flat'],
            'ship_base' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'ship_per_km' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'free_ship_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'bank_name' => ['nullable', 'string', 'max:60', 'required_with:bank_account'],
            'bank_account' => ['nullable', 'string', 'regex:/^[0-9]{5,25}$/', 'required_with:bank_name'],
            'bank_holder' => ['nullable', 'string', 'max:100', 'required_with:bank_account'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $shop->fill([
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'description' => $data['description'] ?? null,
            'city' => $data['city'],
            'address' => $data['address'] ?? null,
            'opening_hours' => $data['opening_hours'] ?? null,
            'instagram' => isset($data['instagram']) ? ltrim($data['instagram'], '@') : null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'shipping_cost' => $data['shipping_cost'],
            'ship_mode' => $data['ship_mode'],
            'ship_base' => $data['ship_base'] ?? null,
            'ship_per_km' => $data['ship_per_km'] ?? null,
            'free_ship_min' => ($data['free_ship_min'] ?? 0) > 0 ? $data['free_ship_min'] : null,
            'cod_enabled' => $request->boolean('cod_enabled'),
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account' => $data['bank_account'] ?? null,
            'bank_holder' => $data['bank_holder'] ?? null,
        ]);

        $shop->logo_path = Uploads::replace($request->file('logo'), $shop->logo_path, 'shops');
        $shop->banner_path = Uploads::replace($request->file('banner'), $shop->banner_path, 'shops');
        $shop->save();

        return redirect()->route('partner.shop.edit')->with('success', 'Profil toko diperbarui.');
    }
}
