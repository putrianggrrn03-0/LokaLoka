<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\LogisticsService;
use App\Models\Order;
use App\Models\Shipment;

class DashboardController extends Controller
{
    public function index()
    {
        $partner = auth()->user()->partner;
        abort_unless($partner, 403);

        $shop = $partner->type === 'seller' ? $partner->shop : null;
        $stats = $recent = $lowStock = $checklist = null;

        if ($shop) {
            $orders = fn () => Order::where('shop_id', $shop->id);
            $products = fn () => $shop->products();

            $stats = [
                'to_confirm' => $orders()->where('status', 'awaiting_confirmation')->count(),
                'to_ship' => $orders()->where('status', 'processing')->count(),
                'unpaid' => $orders()->where('status', 'pending_payment')->count(),
                'balance' => (int) $orders()->where('payment_method', 'gateway')->where('status', 'completed')->whereNull('payout_id')->whereNull('refund_status')->get()->sum('seller_net'),
                'complaints' => \App\Models\Complaint::where('shop_id', $shop->id)->where('status', 'open')->count(),
                'revenue_month' => (int) $orders()->where('status', 'completed')
                    ->where('completed_at', '>=', now()->startOfMonth())->sum('total'),
                'products_total' => $products()->count(),
                'products_active' => $products()->where('is_active', true)->count(),
                'rating' => (float) $shop->reviews()->avg('rating'),
                'reviews' => $shop->reviews()->count(),
            ];

            $recent = $orders()->with(['user', 'items'])->latest()->take(5)->get();
            $lowStock = $products()->where('stock', '<=', 5)->orderBy('stock')->take(5)->get();

            $checklist = [
                ['Logo toko', filled($shop->logo_path)],
                ['Banner toko', filled($shop->banner_path)],
                ['Deskripsi toko', filled($shop->description)],
                ['Rekening pencairan', $shop->hasBankInfo()],
                ['Produk pertama', $stats['products_total'] > 0],
            ];
        }

        // Ringkasan untuk mitra non-seller: [ikon, label, nilai, rute tujuan]
        $b2b = null;
        if ($partner->isApproved() && ! $shop) {
            $id = $partner->id;

            $b2b = match ($partner->type) {
                'logistics' => [
                    ['truck', 'Layanan aktif', LogisticsService::where('partner_id', $id)->where('is_active', true)->count(), 'partner.services.index'],
                    ['package', 'Paket diproses', Shipment::where('courier_partner_id', $id)->whereIn('status', ['ready', 'picked_up', 'in_transit', 'out_for_delivery'])->count(), 'partner.shipments.index'],
                    ['check', 'Paket terkirim', Shipment::where('courier_partner_id', $id)->where('status', 'delivered')->count(), 'partner.shipments.index'],
                    ['wallet', 'Saldo tersedia', 'Rp '.number_format((int) Order::where('courier_partner_id', $id)->where('courier_fee', '>', 0)->where('status', 'completed')->whereNull('courier_payout_id')->whereNull('refund_status')->sum(\Illuminate\Support\Facades\DB::raw('courier_fee - courier_commission')), 0, ',', '.'), 'partner.earnings.index'],
                ],
                default => null,
            };
        }

        return view('partner.dashboard', compact('partner', 'shop', 'stats', 'recent', 'lowStock', 'checklist', 'b2b'));
    }
}
