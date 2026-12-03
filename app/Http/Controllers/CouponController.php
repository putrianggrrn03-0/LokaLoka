<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola kupon. Admin mengelola kupon platform (ditanggung Lokaloka),
 * penjual mengelola kupon toko miliknya (ditanggung penjual).
 */
class CouponController extends Controller
{
    private function isAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    private function base(): string
    {
        return $this->isAdmin() ? 'admin.coupons' : 'partner.coupons';
    }

    private function shopId(): ?int
    {
        if ($this->isAdmin()) {
            return null;
        }
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return $shop->id;
    }

    private function own(Coupon $coupon): Coupon
    {
        abort_unless($coupon->shop_id === $this->shopId() && $coupon->scope === ($this->isAdmin() ? 'platform' : 'shop'), 404);

        return $coupon;
    }

    public function index()
    {
        $coupons = Coupon::where('shop_id', $this->shopId())
            ->where('scope', $this->isAdmin() ? 'platform' : 'shop')
            ->latest()->paginate(15);

        return view('coupons.index', ['coupons' => $coupons, 'base' => $this->base(), 'admin' => $this->isAdmin()]);
    }

    public function create()
    {
        return view('coupons.form', ['coupon' => null, 'base' => $this->base(), 'admin' => $this->isAdmin()]);
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'title' => ['required', 'string', 'max:100', new \App\Rules\NoLinks],
            'type' => ['required', Rule::in(array_keys(Coupon::TYPES))],
            'value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'max_discount' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'min_subtotal' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'per_user_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $data['code'] = Coupon::normalize($data['code']);
        if ($data['type'] === 'percent') {
            if (empty($data['value']) || $data['value'] > 100) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'Persentase potongan harus 1–100.']);
            }
        } elseif ($data['type'] === 'fixed') {
            if (empty($data['value']) || $data['value'] < 1000) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'Potongan nominal minimal Rp 1.000.']);
            }
        } else {
            $data['value'] = 0;
        }
        $data['min_subtotal'] = (int) ($data['min_subtotal'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['scope'] = $this->isAdmin() ? 'platform' : 'shop';
        $data['shop_id'] = $this->shopId();

        Coupon::create($data);

        return redirect()->route($this->base().'.index')->with('success', 'Kupon dibuat.');
    }

    public function edit(Coupon $coupon)
    {
        return view('coupons.form', ['coupon' => $this->own($coupon), 'base' => $this->base(), 'admin' => $this->isAdmin()]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $this->own($coupon);
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route($this->base().'.index')->with('success', 'Kupon diperbarui.');
    }

    public function destroy(Coupon $coupon)
    {
        $this->own($coupon);
        if ($coupon->used_count > 0) {
            // Sudah dipakai: cukup nonaktifkan agar riwayat pesanan tetap utuh.
            $coupon->update(['is_active' => false]);

            return back()->with('success', 'Kupon sudah pernah dipakai, jadi dinonaktifkan (tidak dihapus).');
        }
        $coupon->delete();

        return back()->with('success', 'Kupon dihapus.');
    }
}
