<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Payment::with('user')->latest();
        if (isset(Payment::STATUS[$status])) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('code', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")));
        }

        return view('admin.payments.index', [
            'payments' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'search' => $search,
            'counts' => Payment::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'refunds' => Order::where('refund_status', 'needed')->with(['user', 'shop'])->latest()->get(),
            'paidTotal' => (int) Payment::where('status', 'paid')->sum('amount'),
            'methodCounts' => Order::selectRaw('payment_method, count(*) as c')->groupBy('payment_method')->pluck('c', 'payment_method'),
        ]);
    }

    /** Admin sudah melakukan refund di dashboard Midtrans, lalu menandai selesai di sini. */
    public function refundDone(Order $order)
    {
        abort_unless($order->refund_status === 'needed', 404);

        $order->update(['refund_status' => 'done']);
        AdminLog::record('payment.refund', "Menandai refund pesanan {$order->code} selesai (Rp ".number_format($order->total, 0, ',', '.').')', 'order', $order->id);

        return back()->with('success', 'Refund ditandai selesai.');
    }
}
