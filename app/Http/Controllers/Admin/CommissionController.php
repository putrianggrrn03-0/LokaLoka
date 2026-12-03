<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Shop;
use App\Services\Notifier;

class CommissionController extends Controller
{
    /** Komisi dari pesanan SELESAI, dikelompokkan per toko. */
    public function index()
    {
        $rows = Order::where('status', 'completed')->where('commission_amount', '>', 0)
            ->selectRaw('shop_id, COUNT(*) as orders, SUM(total) as gmv, SUM(commission_amount) as commission,
                SUM(CASE WHEN commission_paid_at IS NULL THEN commission_amount ELSE 0 END) as unpaid,
                SUM(CASE WHEN commission_paid_at IS NULL THEN 1 ELSE 0 END) as unpaid_orders')
            ->groupBy('shop_id')->orderByDesc('unpaid')->with('shop.partner')->get();

        return view('admin.commissions.index', [
            'rows' => $rows,
            'totalCommission' => (int) $rows->sum('commission'),
            'totalUnpaid' => (int) $rows->sum('unpaid'),
            'rate' => (float) config('lokaloka.commission_percent'),
        ]);
    }

    /** Tandai seluruh komisi toko ini lunas (setelah transfer diterima di luar sistem). */
    public function markPaid(Shop $shop)
    {
        $query = Order::where('shop_id', $shop->id)->where('status', 'completed')
            ->where('commission_amount', '>', 0)->whereNull('commission_paid_at');

        $amount = (int) $query->sum('commission_amount');
        if ($amount < 1) {
            return back()->with('error', 'Tidak ada komisi yang belum dibayar untuk toko ini.');
        }

        $query->update(['commission_paid_at' => now()]);

        AdminLog::record('commission.paid', "Menandai komisi toko {$shop->name} lunas (Rp ".number_format($amount, 0, ',', '.').')', 'order', null);
        Notifier::to($shop->partner->user, 'Komisi dinyatakan lunas', 'Terima kasih. Komisi Rp '.number_format($amount, 0, ',', '.').' sudah tercatat lunas.', route('partner.report', [], false), 'partner');

        return back()->with('success', 'Komisi toko ditandai lunas.');
    }
}
