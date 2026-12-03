<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    private function own(Order $order): Order
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return $order;
    }

    public function index(Request $request)
    {
        $status = $request->query('status');

        $query = $request->user()->orders()->with(['shop', 'items', 'shipment'])->latest();
        if (isset(Order::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('orders.index', [
            'orders' => $query->paginate(8)->withQueryString(),
            'status' => $status,
            'counts' => $request->user()->orders()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order, \App\Services\PaymentService $payments)
    {
        $this->own($order)->load(['shop', 'items.product', 'payment', 'shipment.events']);

        // Saat kembali dari halaman bayar (atau webhook belum sampai), cek langsung ke Midtrans.
        if ($order->isGateway() && $order->payment && $order->payment->status === 'pending') {
            $payments->sync($order->payment, request()->query('bayar') === 'kembali');
            $order->refresh()->load(['shop', 'items.product', 'payment']);
        }

        $groupOrders = $order->payment && count($order->payment->order_ids ?? []) > 1
            ? Order::whereIn('id', $order->payment->order_ids)->where('user_id', $order->user_id)->get()
            : collect([$order]);

        $reviewed = $order->user->reviews()
            ->where('order_id', $order->id)
            ->get()
            ->keyBy('product_id');

        return view('orders.show', compact('order', 'reviewed', 'groupOrders'));
    }

    /** Unggah bukti transfer. Disimpan di disk privat dan hanya bisa dilihat pembeli dan penjual terkait. */
    public function proof(Request $request, Order $order)
    {
        $this->own($order);

        if ($order->status !== 'pending_payment' || $order->payment_method !== 'bank_transfer') {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu transfer manual.');
        }

        $data = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $path = Uploads::replace($data['proof'], $order->payment_proof_path, 'payments', 'local');

        $order->update([
            'payment_proof_path' => $path,
            'payment_note' => null,
            'status' => 'awaiting_confirmation',
        ]);

        \App\Services\Notifier::to($order->shop->partner->user, 'Bukti pembayaran masuk · '.$order->code,
            'Periksa bukti transfer dan konfirmasi pesanan.', route('partner.orders.show', $order->code, false), 'order');

        return back()->with('success', 'Bukti pembayaran terkirim. Penjual akan mengonfirmasi segera.');
    }

    public function proofImage(Order $order)
    {
        $this->own($order);
        abort_unless($order->payment_proof_path && Storage::disk('local')->exists($order->payment_proof_path), 404);

        return Storage::disk('local')->response($order->payment_proof_path);
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $this->own($order);

        if ($order->status !== 'pending_payment') {
            return back()->with('error', 'Pesanan yang sudah dibayar tidak bisa dibatalkan sendiri. Hubungi penjual.');
        }

        $orders->cancel($order->load('items'), 'Dibatalkan oleh pembeli');
        \App\Services\Notifier::to($order->shop->partner->user, 'Pesanan dibatalkan · '.$order->code,
            'Pembeli membatalkan pesanan sebelum membayar. Stok dikembalikan.', route('partner.orders.show', $order->code, false), 'order');

        return redirect()->route('orders.show', $order->code)->with('success', 'Pesanan dibatalkan.');
    }

    public function receive(Order $order, OrderService $orders)
    {
        $this->own($order);

        if ($order->status !== 'shipped') {
            return back()->with('error', 'Pesanan ini belum dalam status dikirim.');
        }

        $shipment = $order->shipment;
        if ($shipment && $shipment->status !== 'delivered') {
            return back()->with('error', 'Paket belum ditandai terkirim oleh kurir ('.$shipment->status_label.'). Tombol ini bisa dipakai setelah paket sampai.');
        }

        if ($order->hasActiveComplaint()) {
            return back()->with('error', 'Pesanan ini sedang dikomplain. Selesaikan atau cabut komplain dulu sebelum menekan "Pesanan diterima".');
        }

        $orders->complete($order);
        \App\Services\Notifier::to($order->shop->partner->user, 'Pesanan selesai · '.$order->code,
            'Pembeli menerima pesanan. Transaksi tercatat selesai.', route('partner.orders.show', $order->code, false), 'order');

        return back()->with('success', 'Terima kasih! Pesanan selesai. Bagikan ulasan Anda untuk produk ini.');
    }
}
