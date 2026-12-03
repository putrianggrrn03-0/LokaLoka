<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    private function own(Address $address): Address
    {
        abort_unless($address->user_id === auth()->id(), 404);

        return $address;
    }

    private function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'province' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500', new \App\Rules\NoLinks],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    public function index(Request $request)
    {
        return view('addresses.index', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('addresses.form', [
            'address' => null,
            'next' => $request->query('next'),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate($this->rules());

        // Alamat pertama otomatis jadi utama.
        $makeDefault = $request->boolean('is_default') || ! $user->addresses()->exists();
        if ($makeDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create(array_merge($data, ['is_default' => $makeDefault]));

        if ($request->input('next') === 'checkout') {
            return redirect()->route('checkout.show')->with('success', 'Alamat tersimpan.');
        }

        return redirect()->route('addresses.index')->with('success', 'Alamat tersimpan.');
    }

    public function edit(Address $address)
    {
        return view('addresses.form', ['address' => $this->own($address), 'next' => null]);
    }

    public function update(Request $request, Address $address)
    {
        $this->own($address);
        $data = $request->validate($this->rules());

        if ($request->boolean('is_default')) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address->update(array_merge($data, ['is_default' => $request->boolean('is_default') || $address->is_default]));

        return redirect()->route('addresses.index')->with('success', 'Alamat diperbarui.');
    }

    public function destroy(Request $request, Address $address)
    {
        $this->own($address);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return redirect()->route('addresses.index')->with('success', 'Alamat dihapus.');
    }

    public function makeDefault(Request $request, Address $address)
    {
        $this->own($address);
        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Alamat utama diubah.');
    }
}
