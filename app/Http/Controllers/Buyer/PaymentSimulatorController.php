<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * Halaman bayar PALSU untuk uji coba lokal (tanpa Midtrans). Hanya aktif bila PaymentService::simulator() true.
 * Meniru alur Midtrans: pembeli memilih cara bayar, lalu "membayar"; status diterapkan lewat jalur yang sama
 * dengan notifikasi asli (PaymentService::apply), sehingga pesanan, saldo penjual, dan pencairan teruji penuh.
 */
class PaymentSimulatorController extends Controller
{
    private function guard(Payment $payment, PaymentService $payments): Payment
    {
        abort_unless($payments->simulator() && $payment->provider === 'simulator' && $payment->user_id === auth()->id(), 404);

        return $payment;
    }

    private function firstOrder(Payment $payment): ?Order
    {
        return Order::whereIn('id', $payment->order_ids ?? [])->orderBy('id')->first();
    }

    public function show(Payment $payment, PaymentService $payments)
    {
        $this->guard($payment, $payments);
        $order = $this->firstOrder($payment);

        if ($payment->status !== 'pending' || ! $payment->isActive()) {
            return redirect()->route('orders.show', $order->code)->with('warning', 'Kode pembayaran ini sudah tidak berlaku.');
        }

        return view('payments.simulator', [
            'payment' => $payment,
            'orders' => Order::whereIn('id', $payment->order_ids ?? [])->with('shop')->get(),
            'order' => $order,
        ]);
    }

    public function pay(Request $request, Payment $payment, PaymentService $payments)
    {
        $this->guard($payment, $payments);
        $data = $request->validate([
            'result' => ['required', 'in:success,fail'],
            'via' => ['nullable', 'in:bank_transfer,gopay,shopeepay,qris'],
        ]);
        $order = $this->firstOrder($payment);

        if ($payment->status !== 'pending' || ! $payment->isActive()) {
            return redirect()->route('orders.show', $order->code)->with('warning', 'Kode pembayaran ini sudah tidak berlaku.');
        }

        if ($data['result'] === 'success') {
            $payments->apply($payment, [
                'transaction_status' => 'settlement', 'fraud_status' => 'accept',
                'gross_amount' => $payment->amount, 'payment_type' => $data['via'] ?? 'qris',
            ]);

            return redirect()->route('orders.show', $order->code)->with('success', 'Pembayaran (simulasi) berhasil. Pesanan otomatis berstatus dibayar.');
        }

        $payments->apply($payment, ['transaction_status' => 'deny', 'gross_amount' => $payment->amount, 'payment_type' => $data['via'] ?? null]);

        return redirect()->route('orders.show', $order->code)->with('error', 'Pembayaran (simulasi) gagal. Buat kode baru untuk mencoba lagi.');
    }
}
