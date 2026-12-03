<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /** Faktur cetak. Boleh dibuka pembeli pemilik, pemilik toko, dan admin. */
    public function show(Request $request, Order $order)
    {
        $u = $request->user();
        $order->load(['shop.partner', 'user', 'items', 'shipment']);

        $allowed = $u->isAdmin()
            || $order->user_id === $u->id
            || ($order->shop?->partner?->user_id === $u->id);
        abort_unless($allowed, 404);

        return view('orders.invoice', compact('order'));
    }
}
