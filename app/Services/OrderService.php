<?php

namespace App\Services;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Services\Notifier;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
    /**
     * Ringkasan keranjang, dikelompokkan per toko (satu toko = satu pesanan).
     * Dipakai halaman keranjang dan checkout agar angkanya selalu sama dengan pesanan final.
     */
    public function summary(User $user, ?Address $address = null, ?string $couponCode = null, string $service = 'reguler'): object
    {
        $items = CartItem::with(['product.shop.partner', 'product.category', 'variant'])
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn ($item) => $item->product !== null);

        $shipper = app(ShippingService::class);

        $groups = $items->groupBy(fn ($item) => $item->product->shop_id)->map(function (Collection $group) use ($shipper, $address, $service) {
            $shop = $group->first()->product->shop;

            $lines = $group->map(function ($item) {
                $product = $item->product;
                $variant = $item->variant_id ? $item->variant : null;
                $unit = $product->priceFor($item->quantity, $variant);

                return (object) [
                    'item' => $item,
                    'product' => $product,
                    'variant' => $variant,
                    'qty' => $item->quantity,
                    'unit' => $unit,
                    'subtotal' => $unit * $item->quantity,
                    'available' => $product->is_active
                        && $product->shop->partner->isApproved()
                        && (! $item->variant_id || ($variant && $variant->is_active))
                        && $item->availableStock() >= $item->quantity,
                ];
            })->values();

            $subtotal = $lines->sum('subtotal');
            $grams = (int) $lines->sum(fn ($l) => (int) $l->product->weight_grams * $l->qty);
            $quote = $shipper->quote($shop, $address, $grams, $service, $subtotal);

            return (object) [
                'shop' => $shop,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'shipping' => $quote['cost'],
                'distance' => $quote['km'],
                'ship_note' => $quote['note'],
                'quote' => $quote,
                'grams' => $grams,
                'discount_product' => 0,
                'discount_ship' => 0,
                'discount' => 0,
                'total' => $subtotal + $quote['cost'],
                'cod_ok' => false,
                'ok' => $lines->every(fn ($l) => $l->available),
                'has_bank' => $shop->hasBankInfo(),
            ];
        })->values();

        // Kupon (opsional)
        $coupon = null;
        $couponError = null;
        if ($couponCode) {
            $svc = app(CouponService::class);
            $coupon = $svc->find($couponCode);
            $res = $svc->evaluate($coupon, $user, $groups);
            if ($res['ok']) {
                foreach ($groups as $g) {
                    $d = $res['discounts'][$g->shop->id] ?? ['product' => 0, 'ship' => 0];
                    $g->discount_product = $d['product'];
                    $g->discount_ship = $d['ship'];
                    $g->discount = $d['product'] + $d['ship'];
                }
            } else {
                $couponError = $res['message'];
                $coupon = null;
            }
        }

        $max = (int) config('lokaloka.payment.cod_max_amount');
        foreach ($groups as $g) {
            $g->total = $g->subtotal + $g->shipping - $g->discount;
            $g->cod_ok = (bool) $g->shop->cod_enabled && $g->total <= $max;
        }

        return (object) [
            'groups' => $groups,
            'count' => (int) $items->sum('quantity'),
            'subtotal' => $groups->sum('subtotal'),
            'shipping' => $groups->sum('shipping'),
            'discount' => $groups->sum('discount'),
            'total' => $groups->sum('total'),
            'ok' => $groups->every(fn ($g) => $g->ok),
            'coupon' => $coupon,
            'coupon_error' => $couponError,
        ];
    }

    /**
     * Ubah isi keranjang menjadi pesanan (satu per toko), kurangi stok, kosongkan keranjang.
     * Semua dalam satu transaksi: gagal di satu titik berarti tidak ada yang tersimpan.
     *
     * @return Collection<int, Order>
     */
    public function place(User $user, Address $address, ?string $note = null, string $method = 'bank_transfer', ?string $couponCode = null, string $service = 'reguler'): \Illuminate\Database\Eloquent\Collection
    {
        if (! in_array($method, ['bank_transfer', 'gateway', 'cod'], true)) {
            throw new RuntimeException('Metode pembayaran tidak dikenal.');
        }
        if ($method === 'gateway' && ! app(PaymentService::class)->enabled()) {
            throw new RuntimeException('Pembayaran online belum tersedia. Pilih metode lain.');
        }

        $shipper = app(ShippingService::class);

        return DB::transaction(function () use ($user, $address, $note, $method, $shipper, $couponCode, $service) {
            $items = CartItem::with('product.shop.partner')->where('user_id', $user->id)->get()
                ->filter(fn ($item) => $item->product !== null);

            if ($items->isEmpty()) {
                throw new RuntimeException('Keranjang Anda kosong.');
            }

            // 1) Siapkan baris per toko + kurangi stok (dengan kunci baris).
            $built = collect();

            foreach ($items->groupBy(fn ($item) => $item->product->shop_id) as $group) {
                $shop = $group->first()->product->shop;

                if (! $shop->partner->isApproved()) {
                    throw new RuntimeException("Toko \"{$shop->name}\" sedang tidak melayani pesanan.");
                }
                if ($method === 'bank_transfer' && ! $shop->hasBankInfo()) {
                    throw new RuntimeException("Toko \"{$shop->name}\" belum menyiapkan rekening pembayaran. Pilih metode lain.");
                }
                if ($method === 'cod' && ! $shop->cod_enabled) {
                    throw new RuntimeException("Toko \"{$shop->name}\" tidak melayani bayar di tempat (COD).");
                }

                $lines = [];
                $subtotal = 0;
                $grams = 0;

                foreach ($group as $cartItem) {
                    // Kunci baris produk agar dua pembeli tidak bisa membeli stok terakhir bersamaan.
                    $product = Product::whereKey($cartItem->product_id)->lockForUpdate()->first();

                    if (! $product || ! $product->is_active) {
                        throw new RuntimeException("Produk \"{$cartItem->product->name}\" sudah tidak tersedia.");
                    }

                    $variant = null;
                    if ($cartItem->variant_id) {
                        $variant = ProductVariant::whereKey($cartItem->variant_id)->where('product_id', $product->id)->lockForUpdate()->first();
                        if (! $variant || ! $variant->is_active) {
                            throw new RuntimeException("Varian produk \"{$product->name}\" sudah tidak tersedia.");
                        }
                        if ($variant->stock < $cartItem->quantity) {
                            throw new RuntimeException("Stok \"{$product->name} ({$variant->name})\" tidak mencukupi (tersisa {$variant->stock}).");
                        }
                    } elseif ($product->stock < $cartItem->quantity) {
                        throw new RuntimeException("Stok \"{$product->name}\" tidak mencukupi (tersisa {$product->stock}).");
                    }

                    $unit = $product->priceFor($cartItem->quantity, $variant);
                    $lineTotal = $unit * $cartItem->quantity;
                    $subtotal += $lineTotal;
                    $grams += (int) $product->weight_grams * $cartItem->quantity;

                    if ($variant) {
                        $variant->decrement('stock', $cartItem->quantity);
                        $product->decrement('stock', $cartItem->quantity); // stok produk = jumlah stok varian
                    } else {
                        $product->decrement('stock', $cartItem->quantity);
                    }

                    $lines[] = [
                        'product_id' => $product->id,
                        'variant_id' => $variant?->id,
                        'variant_name' => $variant?->name,
                        'product_name' => $product->name,
                        'image_path' => $product->image_path,
                        'unit_price' => $unit,
                        'qty' => $cartItem->quantity,
                        'subtotal' => $lineTotal,
                    ];
                }

                $quote = $shipper->quote($shop, $address, $grams, $service, $subtotal);
                if (! $quote['available']) {
                    throw new RuntimeException('Layanan '.ShippingService::SERVICES[$service]['label'].' tidak tersedia untuk pengiriman dari "'.$shop->name.'" ke alamat ini. Pilih layanan lain.');
                }

                $built->push((object) [
                    'shop' => $shop,
                    'lines' => $lines,
                    'subtotal' => $subtotal,
                    'shipping' => $quote['cost'],
                    'quote' => $quote,
                    'grams' => $grams,
                    'discount_product' => 0,
                    'discount_ship' => 0,
                ]);
            }

            // 2) Kupon: dikunci & dievaluasi ulang di dalam transaksi.
            $coupon = null;
            if ($couponCode) {
                $found = app(CouponService::class)->find($couponCode);
                $coupon = $found ? Coupon::whereKey($found->id)->lockForUpdate()->first() : null;
                $res = app(CouponService::class)->evaluate($coupon, $user, $built);
                if (! $res['ok']) {
                    throw new RuntimeException($res['message']);
                }
                foreach ($built as $g) {
                    $d = $res['discounts'][$g->shop->id] ?? ['product' => 0, 'ship' => 0];
                    $g->discount_product = $d['product'];
                    $g->discount_ship = $d['ship'];
                }
            }

            // 3) Buat pesanan.
            $orders = new \Illuminate\Database\Eloquent\Collection();
            $batch = null;
            $rate = max(0.0, min(100.0, (float) config('lokaloka.commission_percent')));

            foreach ($built as $g) {
                $discount = $g->discount_product + $g->discount_ship;
                $total = $g->subtotal + $g->shipping - $discount;

                if ($method === 'cod' && $total > (int) config('lokaloka.payment.cod_max_amount')) {
                    throw new RuntimeException('Nilai pesanan dari "'.$g->shop->name.'" melebihi batas COD (Rp '.number_format((int) config('lokaloka.payment.cod_max_amount'), 0, ',', '.').').');
                }

                // Kupon toko ditanggung penjual (komisi dihitung dari harga setelah potongan);
                // kupon platform ditanggung Lokaloka (komisi tetap dari harga penuh).
                $fundedBy = $discount > 0 ? ($coupon->scope === 'shop' ? 'shop' : 'platform') : null;
                $commissionBase = $fundedBy === 'shop' ? max(0, $g->subtotal - $g->discount_product) : $g->subtotal;

                $order = Order::create([
                    'code' => $this->newCode(),
                    'user_id' => $user->id,
                    'shop_id' => $g->shop->id,
                    'status' => $method === 'cod' ? 'processing' : 'pending_payment',
                    'payment_method' => $method,
                    'shipping_distance' => $g->quote['km'],
                    'ship_service' => $g->quote['service'],
                    'ship_eta' => $g->quote['eta'],
                    'shipping_weight' => $g->grams,
                    'expires_at' => $method === 'cod' ? null : $this->expiryFromNow(),
                    'commission_rate' => $rate,
                    'commission_amount' => (int) round($commissionBase * $rate / 100),
                    'recipient_name' => $address->recipient_name,
                    'recipient_phone' => $address->phone,
                    'ship_province' => $address->province,
                    'ship_city' => $address->city,
                    'ship_address' => $address->address,
                    'ship_postal' => $address->postal_code,
                    'note' => $note,
                    'subtotal' => $g->subtotal,
                    'shipping_cost' => $g->shipping,
                    'shipping_subsidy' => (int) ($g->quote['parts']['free'] ?? 0),
                    'discount' => $discount,
                    'discount_by' => $fundedBy,
                    'coupon_id' => $discount > 0 ? $coupon->id : null,
                    'coupon_code' => $discount > 0 ? $coupon->code : null,
                    'total' => $total,
                ]);

                $order->items()->createMany($g->lines);
                $orders->push($order);
                $batch ??= $order->code;

                if ($discount > 0) {
                    CouponUse::create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $order->id, 'amount' => $discount, 'batch' => $batch]);
                }

                Notifier::to($g->shop->partner->user, 'Pesanan baru '.$order->code,
                    $user->name.' memesan senilai Rp '.number_format($order->total, 0, ',', '.').($method === 'cod' ? ' (COD: tagih tunai saat barang diterima). Segera proses.' : '. Menunggu pembayaran pembeli.'),
                    route('partner.orders.show', $order->code, false), 'order');
            }

            if ($coupon && $orders->contains(fn ($o) => $o->discount > 0)) {
                $coupon->increment('used_count');
            }

            CartItem::where('user_id', $user->id)->delete();

            return $orders;
        });
    }

    /** Batalkan pesanan dan kembalikan stok & kuota kupon. Pesanan selesai/dibatalkan/dikirim tidak bisa dibatalkan. */
    /**
     * @param  bool  $afterShipment  izinkan membatalkan pesanan berstatus "dikirim" (paket gagal/dikembalikan)
     * @param  bool  $restock  kembalikan stok (false bila paket hilang dan tidak kembali ke penjual)
     */
    public function cancel(Order $order, string $reason, bool $afterShipment = false, bool $restock = true): bool
    {
        $allowed = ['pending_payment', 'awaiting_confirmation', 'processing'];
        if ($afterShipment) {
            $allowed[] = 'shipped';
        }
        if (! in_array($order->status, $allowed, true)) {
            return false;
        }

        DB::transaction(function () use ($order, $reason, $restock) {
            foreach ($restock ? $order->items : [] as $item) {
                if ($item->variant_id) {
                    ProductVariant::whereKey($item->variant_id)->increment('stock', $item->qty);
                }
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('stock', $item->qty);
                }
            }

            // Kembalikan pemakaian kupon; kuota ikut kembali bila seluruh pesanan satu checkout batal.
            if ($order->coupon_id) {
                $use = CouponUse::where('order_id', $order->id)->first();
                if ($use) {
                    $batch = $use->batch;
                    $use->delete();
                    if (! CouponUse::where('coupon_id', $order->coupon_id)->where('batch', $batch)->exists()) {
                        Coupon::whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
                    }
                }
            }

            $order->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
                // Pembayaran online yang sudah masuk harus dikembalikan ke pembeli.
                'refund_status' => $order->payment_method === 'gateway' && $order->paid_at ? 'needed' : $order->refund_status,
            ]);
        });

        if ($order->refund_status === 'needed') {
            Notifier::toAdmins('Perlu refund · '.$order->code, 'Pesanan online yang sudah dibayar dibatalkan (Rp '.number_format($order->total, 0, ',', '.').'). Lakukan refund lewat dashboard Midtrans lalu tandai selesai.', route('admin.payments.index', [], false), 'payment');
        }
        app(PaymentService::class)->closeIfUnneeded($order->payment);

        return true;
    }

    /** Selesaikan pesanan (dipakai pembeli menekan "diterima" maupun auto-selesai). */
    public function complete(Order $order): void
    {
        $data = ['status' => 'completed', 'completed_at' => now()];

        if ($order->isCod() && ! $order->paid_at) {
            $data['paid_at'] = now(); // uang tunai diterima penjual dari kurir/pembeli
        }
        if ($order->isGateway()) {
            // Komisi sudah otomatis dipotong dari dana yang dipegang platform (saat pencairan).
            $data['commission_paid_at'] = now();
        }

        $order->update($data);
    }

    /** Batas waktu bayar; null bila kedaluwarsa dimatikan (jam = 0). */
    public function expiryFromNow(): ?\Illuminate\Support\Carbon
    {
        $hours = (int) config('lokaloka.order_expiry_hours');

        return $hours > 0 ? now()->addHours($hours) : null;
    }

    private function newCode(): string
    {
        do {
            $code = 'LKL-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::where('code', $code)->exists());

        return $code;
    }
}
