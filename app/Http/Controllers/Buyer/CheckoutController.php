<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request, OrderService $orders, PaymentService $payments, ShippingService $shipper)
    {
        $user = $request->user();
        $addresses = $user->addresses()->orderByDesc('is_default')->latest()->get();

        $selected = $addresses->firstWhere('id', (int) old('address_id')) ?? $addresses->first();
        $service = in_array(old('service'), array_keys(ShippingService::SERVICES), true) ? old('service') : 'reguler';
        $cart = $orders->summary($user, $selected, session('checkout.coupon'), $service);
        if (session('checkout.coupon') && ! $cart->coupon) {
            session()->forget('checkout.coupon'); // kupon sudah tidak valid lagi
            session()->flash('warning', $cart->coupon_error ?: 'Kupon dilepas karena sudah tidak berlaku.');
        }

        if ($cart->count === 0) {
            return redirect()->route('cart.index');
        }

        if ($addresses->isEmpty()) {
            return redirect()->route('addresses.create', ['next' => 'checkout'])
                ->with('warning', 'Tambahkan alamat pengiriman dulu untuk melanjutkan.');
        }

        // Ongkir untuk setiap alamat × layanan × toko, agar halaman bisa menghitung ulang tanpa memuat ulang.
        $quotes = [];
        foreach ($addresses as $a) {
            foreach (array_keys(ShippingService::SERVICES) as $svc) {
                $perShop = [];
                $sum = 0;
                $avail = true;
                foreach ($cart->groups as $g) {
                    $q = $shipper->quote($g->shop, $a, $g->grams, $svc, $g->subtotal);
                    $perShop[$g->shop->id] = ['cost' => $q['cost'], 'note' => $q['note'], 'eta' => $q['eta'], 'kg' => $q['kg'], 'parts' => $q['parts']];
                    $sum += $q['cost'];
                    $avail = $avail && $q['available'];
                }
                $quotes[$a->id][$svc] = ['shops' => $perShop, 'shipping' => $sum, 'available' => $avail];
            }
        }
        $serviceInfo = ShippingService::SERVICES;

        $methods = [
            'gateway' => [
                'label' => 'Bayar online',
                'desc' => 'Virtual Account, e-wallet, atau QRIS. Pesanan otomatis terbayar begitu pembayaran masuk.',
                'ok' => $payments->enabled(),
                'why' => 'Pembayaran online belum diaktifkan pengelola.',
            ],
            'cod' => [
                'label' => 'Bayar di tempat (COD)',
                'desc' => 'Bayar tunai saat barang diterima. Maks. Rp '.number_format((int) config('lokaloka.payment.cod_max_amount'), 0, ',', '.').' per toko.',
                'ok' => $cart->groups->every(fn ($g) => $g->cod_ok),
                'why' => 'Ada toko yang tidak melayani COD atau nilainya melebihi batas.',
            ],
        ];
        $default = collect($methods)->filter(fn ($m) => $m['ok'])->keys()->first();

        $couponJs = null;
        if ($cart->coupon) {
            $couponJs = [
                'type' => $cart->coupon->type,
                'cap' => $cart->coupon->max_discount ? (int) $cart->coupon->max_discount : null,
                'shops' => $cart->groups->filter(fn ($g) => $cart->coupon->scope !== 'shop' || $g->shop->id === $cart->coupon->shop_id)->pluck('shop.id')->values(),
                'product' => $cart->groups->mapWithKeys(fn ($g) => [$g->shop->id => (int) $g->discount_product]),
            ];
        }

        // Daftar kupon yang relevan untuk isi keranjang ini (platform + toko yang ada di keranjang).
        $shopSubtotals = $cart->groups->mapWithKeys(fn ($g) => [$g->shop->id => (int) $g->subtotal]);
        $usedByMe = \App\Models\CouponUse::where('user_id', $user->id)->selectRaw('coupon_id, count(*) as c')->groupBy('coupon_id')->pluck('c', 'coupon_id');
        $pickList = \App\Http\Controllers\PromoController::availableCoupons()
            ->filter(fn ($c) => $c->scope === 'platform' || $shopSubtotals->has($c->shop_id))
            ->map(function ($c) use ($cart, $shopSubtotals, $usedByMe) {
                $base = $c->scope === 'shop' ? (int) $shopSubtotals->get($c->shop_id, 0) : (int) $cart->subtotal;
                $c->pick_note = ($usedByMe[$c->id] ?? 0) >= $c->per_user_limit ? 'Sudah Anda pakai'
                    : ($base < $c->min_subtotal ? 'Belanja kurang Rp '.number_format($c->min_subtotal - $base, 0, ',', '.').' lagi' : null);

                return $c;
            })->sortBy(fn ($c) => $c->pick_note ? 1 : 0)->values();

        return view('checkout.show', [
            'pickList' => $pickList,
            'couponJs' => $couponJs,
            'cart' => $cart, 'addresses' => $addresses, 'selected' => $selected,
            'quotes' => $quotes, 'serviceInfo' => $serviceInfo, 'methods' => $methods, 'defaultMethod' => old('method', $default),
            'channels' => config('lokaloka.payment.channels'),
            'sim' => $payments->simulator(),
        ]);
    }

    /** Pasang / lepas kupon (disimpan di sesi sampai pesanan dibuat). */
    public function coupon(Request $request, OrderService $orders)
    {
        $user = $request->user();
        $keep = $request->only('address_id', 'method', 'channel', 'note', 'service');

        if ($request->input('op') === 'remove') {
            session()->forget('checkout.coupon');

            return redirect()->route('checkout.show')->withInput($keep)->with('success', 'Kupon dilepas.');
        }

        $data = $request->validate(['coupon' => ['required', 'string', 'max:30']]);
        $code = \App\Models\Coupon::normalize($data['coupon']);
        $address = $user->addresses()->whereKey((int) $request->input('address_id'))->first() ?? $user->addresses()->orderByDesc('is_default')->first();

        $cart = $orders->summary($user, $address, $code, $this->service($request));
        if (! $cart->coupon) {
            return redirect()->route('checkout.show')->withInput($keep)->with('error', $cart->coupon_error ?: 'Kupon tidak dapat dipakai.');
        }

        session(['checkout.coupon' => $cart->coupon->code]);

        return redirect()->route('checkout.show')->withInput($keep)->with('success', 'Kupon '.$cart->coupon->code.' dipakai. Potongan Rp '.number_format($cart->discount, 0, ',', '.').'.');
    }

    public function store(Request $request, OrderService $orders, PaymentService $payments)
    {
        $user = $request->user();

        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'method' => ['required', 'in:gateway,cod'],
            'channel' => ['nullable', 'string', 'max:20'],
            'service' => ['nullable', 'in:hemat,reguler,instan'],
            'note' => ['nullable', 'string', 'max:300', new \App\Rules\NoLinks],
        ]);

        $address = $user->addresses()->whereKey($data['address_id'])->first();
        if (! $address) {
            return back()->withErrors(['address_id' => 'Pilih alamat pengiriman yang valid.'])->withInput();
        }

        $service = $data['service'] ?? 'reguler';
        $cart = $orders->summary($user, $address, session('checkout.coupon'), $service);
        if ($cart->count === 0) {
            return redirect()->route('cart.index');
        }
        if (! $cart->ok) {
            return redirect()->route('cart.index')->with('error', 'Ada produk yang stoknya berubah. Periksa keranjang Anda.');
        }

        try {
            $placed = $orders->place($user, $address, $data['note'] ?? null, $data['method'], session('checkout.coupon'), $service);
            session()->forget('checkout.coupon');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($data['method'] === 'gateway') {
            try {
                $payment = $payments->start($user, $placed->load('shop'), $data['channel'] ?? 'all');

                return redirect()->away($payment->redirect_url);
            } catch (RuntimeException $e) {
                // Pesanan sudah tersimpan; pembeli bisa mencoba bayar lagi dari halaman pesanan.
                return redirect()->route('orders.show', $placed->first()->code)
                    ->with('warning', 'Pesanan dibuat, tetapi pembayaran belum bisa dimulai: '.$e->getMessage().' Tekan "Bayar sekarang" untuk mencoba lagi.');
            }
        }

        if ($data['method'] === 'cod') {
            return redirect()->route($placed->count() === 1 ? 'orders.show' : 'orders.index', $placed->count() === 1 ? [$placed->first()->code] : [])
                ->with('success', 'Pesanan COD dibuat. Siapkan uang tunai saat barang tiba.');
        }

        return redirect()->route('orders.index', ['status' => 'pending_payment'])
            ->with('success', $placed->count().' pesanan dibuat (satu per toko). Selesaikan pembayaran tiap pesanan.');
    }

    private function service(Request $request): string
    {
        $s = (string) $request->input('service', 'reguler');

        return isset(ShippingService::SERVICES[$s]) ? $s : 'reguler';
    }
}
