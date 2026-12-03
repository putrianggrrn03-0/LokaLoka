<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentController extends Controller
{
    private function own(Order $order): Order
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return $order;
    }

    /** Mulai/lanjutkan pembayaran online; bila kodenya kedaluwarsa otomatis dibuat kode baru. */
    public function start(Request $request, Order $order, PaymentService $payments)
    {
        $this->own($order);
        if (! $order->isGateway() || $order->status !== 'pending_payment') {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu pembayaran online.');
        }

        // Semua pesanan yang dibayar bersama dalam satu kode.
        $ids = $order->payment?->order_ids ?: [$order->id];
        $group = Order::whereIn('id', $ids)->where('user_id', auth()->id())->with(['shop', 'payment'])->get();

        try {
            $payment = $payments->start($request->user(), $group, (string) $request->input('channel', $order->payment?->channel ?? 'all'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($payment->redirect_url);
    }

    /** Dipolling halaman pesanan tiap beberapa detik agar status terbarui otomatis. */
    public function status(Order $order, PaymentService $payments)
    {
        $this->own($order);
        $payment = $order->payment;

        if ($payment && $payment->status === 'pending') {
            $payment = $payments->sync($payment, request()->boolean('force'));
            $order->refresh();
        }

        return response()->json([
            'order_status' => $order->status,
            'sig' => md5(json_encode($payments->instructions($payment))),
            'payment_status' => $payment?->status,
            'seconds_left' => $payment && $payment->status === 'pending' && $payment->expires_at ? max(0, now()->diffInSeconds($payment->expires_at, false)) : 0,
        ]);
    }
}
