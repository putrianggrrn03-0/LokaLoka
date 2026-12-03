<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    private function shopId(): int
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return $shop->id;
    }

    private function own(Order $order): Order
    {
        abort_unless($order->shop_id === $this->shopId(), 404);

        return $order;
    }

    public function index(Request $request)
    {
        $shopId = $this->shopId();
        $status = $request->query('status');

        $query = Order::where('shop_id', $shopId)->with(['user', 'items'])->latest();
        if (isset(Order::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('partner.orders.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'status' => $status,
            'counts' => Order::where('shop_id', $shopId)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $this->own($order)->load(['user', 'items', 'shipment.events.actor']);
        $couriers = \App\Models\Partner::where('type', 'logistics')->where('status', 'approved')->orderBy('business_name')->get();

        return view('partner.orders.show', compact('order', 'couriers'));
    }

    public function proofImage(Order $order)
    {
        $this->own($order);
        abort_unless($order->payment_proof_path && Storage::disk('local')->exists($order->payment_proof_path), 404);

        return Storage::disk('local')->response($order->payment_proof_path);
    }

    /** Pembayaran sesuai: pesanan masuk tahap diproses. */
    public function confirm(Order $order)
    {
        $this->own($order);

        if ($order->status !== 'awaiting_confirmation') {
            return back()->with('error', 'Pesanan ini tidak menunggu konfirmasi pembayaran.');
        }

        $order->update(['status' => 'processing', 'paid_at' => now(), 'payment_note' => null, 'expires_at' => null]);
        Notifier::to($order->user, 'Pembayaran dikonfirmasi · '.$order->code, 'Penjual sedang menyiapkan pesanan Anda.', route('orders.show', $order->code, false), 'order');

        return back()->with('success', 'Pembayaran dikonfirmasi. Siapkan dan kirim pesanan.');
    }

    /** Bukti tidak sesuai: kembali ke menunggu pembayaran dengan catatan untuk pembeli. */
    public function rejectProof(Request $request, Order $order, OrderService $orders)
    {
        $this->own($order);

        if ($order->status !== 'awaiting_confirmation') {
            return back()->with('error', 'Pesanan ini tidak menunggu konfirmasi pembayaran.');
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:300', new \App\Rules\NoLinks]]);

        if ($order->payment_proof_path) {
            Storage::disk('local')->delete($order->payment_proof_path);
        }

        $order->update([
            'status' => 'pending_payment',
            'payment_proof_path' => null,
            'payment_note' => $data['reason'],
            'expires_at' => $orders->expiryFromNow(),
        ]);
        Notifier::to($order->user, 'Bukti pembayaran ditolak · '.$order->code, $data['reason'].' Silakan unggah ulang bukti yang benar.', route('orders.show', $order->code, false), 'order');

        return back()->with('success', 'Bukti pembayaran ditolak. Pembeli diminta mengunggah ulang.');
    }

    public function ship(Request $request, Order $order, \App\Services\ShipmentService $shipments)
    {
        $this->own($order);

        if ($order->status !== 'processing') {
            return back()->with('error', 'Pesanan harus berstatus diproses sebelum dikirim.');
        }

        $data = $request->validate([
            'mode' => ['required', 'in:partner,manual'],
            'courier_partner_id' => ['required_if:mode,partner', 'nullable', 'integer'],
            'courier' => ['required_if:mode,manual', 'nullable', 'string', 'max:60', new \App\Rules\NoLinks],
            'tracking_number' => ['required_if:mode,manual', 'nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-_\/]+$/'],
        ], ['tracking_number.regex' => 'Nomor resi hanya boleh huruf, angka, dan tanda hubung.']);

        $order->load('shop', 'user');

        if ($data['mode'] === 'partner') {
            $courier = \App\Models\Partner::where('type', 'logistics')->where('status', 'approved')->find($data['courier_partner_id']);
            if (! $courier) {
                return back()->withErrors(['courier_partner_id' => 'Kurir mitra tidak ditemukan atau belum disetujui.'])->withInput();
            }
            $shipments->ship($order, $courier, $courier->business_name, null, $request->user());
        } else {
            $shipments->ship($order, null, $data['courier'], $data['tracking_number'], $request->user());
        }

        return back()->with('success', 'Pesanan ditandai dikirim. Pembeli sudah diberi tahu.');
    }

    /** Paket gagal diantar / dikembalikan: penjual mengirim ulang paket (kurir mitra atau kurir lain). */
    public function reship(Request $request, Order $order, \App\Services\ShipmentService $shipments)
    {
        $this->own($order);
        $order->load('shop', 'user', 'shipment');

        if (! $order->hasDeliveryProblem()) {
            return back()->with('error', 'Pesanan ini tidak sedang bermasalah dalam pengiriman.');
        }
        if ($order->shipments()->count() > (int) config('lokaloka.max_reship')) {
            return back()->with('error', 'Batas kirim ulang sudah tercapai. Silakan kembalikan dana ke pembeli.');
        }
        if ($order->hasActiveComplaint()) {
            return back()->with('error', 'Ada komplain yang sedang berjalan. Selesaikan dulu komplainnya.');
        }

        $data = $request->validate([
            'mode' => ['required', 'in:partner,manual'],
            'courier_partner_id' => ['required_if:mode,partner', 'nullable', 'integer'],
            'courier' => ['required_if:mode,manual', 'nullable', 'string', 'max:60', new \App\Rules\NoLinks],
            'tracking_number' => ['required_if:mode,manual', 'nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-_\/]+$/'],
        ], ['tracking_number.regex' => 'Nomor resi hanya boleh huruf, angka, dan tanda hubung.']);

        if ($data['mode'] === 'partner') {
            $courier = \App\Models\Partner::where('type', 'logistics')->where('status', 'approved')->find($data['courier_partner_id']);
            if (! $courier) {
                return back()->withErrors(['courier_partner_id' => 'Kurir mitra tidak ditemukan atau belum disetujui.'])->withInput();
            }
            $shipments->ship($order, $courier, $courier->business_name, null, $request->user());
        } else {
            $shipments->ship($order, null, $data['courier'], $data['tracking_number'], $request->user());
        }

        return back()->with('success', 'Paket dikirim ulang. Pembeli sudah diberi tahu.');
    }

    /** Paket gagal diantar / dikembalikan: penjual membatalkan pesanan dan mengembalikan dana ke pembeli. */
    public function refund(Request $request, Order $order, OrderService $orders)
    {
        $this->own($order);
        $order->load('shipment', 'items');

        if (! $order->hasDeliveryProblem()) {
            return back()->with('error', 'Pesanan ini tidak sedang bermasalah dalam pengiriman.');
        }
        if ($order->hasActiveComplaint()) {
            return back()->with('error', 'Ada komplain yang sedang berjalan. Selesaikan dulu lewat menu Komplain.');
        }

        $data = $request->validate(['note' => ['nullable', 'string', 'max:200', new \App\Rules\NoLinks]]);

        $returned = $order->shipment->status === 'returned';
        $reason = 'Paket '.($returned ? 'dikembalikan ke penjual' : 'gagal diantar').'; dana dikembalikan oleh penjual.'.(! empty($data['note']) ? ' '.$data['note'] : '');

        if (! $orders->cancel($order, $reason, true, $returned)) {
            return back()->with('error', 'Pesanan tidak bisa dibatalkan pada statusnya sekarang.');
        }

        $msg = $order->fresh()->refund_status === 'needed'
            ? 'Dana Rp '.number_format($order->total, 0, ',', '.').' akan dikembalikan admin ke metode pembayaran Anda.'
            : 'Pesanan COD: Anda tidak perlu membayar apa pun.';
        Notifier::to($order->user, 'Pesanan dibatalkan, dana dikembalikan · '.$order->code, $msg, route('orders.show', $order->code, false), 'order');

        return back()->with('success', $returned ? 'Pesanan dibatalkan, stok dikembalikan, dan dana pembeli diproses refund.' : 'Pesanan dibatalkan dan dana pembeli diproses refund.');
    }

    /** Pembaruan status untuk pengiriman dengan kurir lain (manual) oleh penjual. */
    public function track(Request $request, Order $order, \App\Services\ShipmentService $shipments)
    {
        $this->own($order);
        $shipment = $order->shipment;
        abort_unless($shipment && ! $shipment->courier_partner_id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:in_transit,out_for_delivery,delivered,failed,returned'],
            'note' => ['nullable', 'string', 'max:255', new \App\Rules\NoLinks],
        ]);

        if (! $shipments->update($shipment, $data['status'], $data['note'] ?? null, null, $request->user())) {
            return back()->with('error', 'Pengiriman sudah selesai.');
        }

        return back()->with('success', 'Status pengiriman diperbarui.');
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $this->own($order);

        $data = $request->validate(['reason' => ['required', 'string', 'max:300', new \App\Rules\NoLinks]]);

        if (! $orders->cancel($order->load('items'), 'Dibatalkan penjual: '.$data['reason'])) {
            return back()->with('error', 'Pesanan ini tidak bisa dibatalkan pada statusnya sekarang.');
        }

        Notifier::to($order->user, 'Pesanan dibatalkan · '.$order->code, 'Penjual membatalkan pesanan: '.$data['reason'], route('orders.show', $order->code, false), 'order');

        return back()->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }
}
