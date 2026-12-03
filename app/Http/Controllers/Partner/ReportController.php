<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\PeriodReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public const PERIODS = ['7' => '7 hari', '30' => '30 hari', '90' => '90 hari', 'semua' => 'Semua'];

    public function index(Request $request)
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        $period = array_key_exists((string) $request->query('periode'), self::PERIODS) ? (string) $request->query('periode') : '30';
        $from = $period === 'semua' ? null : now()->subDays((int) $period - 1)->startOfDay();

        // Pendapatan dihitung dari pesanan SELESAI saja (uang sudah pasti diterima).
        $completed = fn () => Order::where('shop_id', $shop->id)->where('status', 'completed')
            ->when($from, fn ($q) => $q->where('completed_at', '>=', $from));

        $orderIds = $completed()->pluck('id');

        $daily = $completed()
            ->selectRaw('DATE(completed_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')->orderBy('day')->get()->take(-31)->values();

        $mode = array_key_exists((string) $request->query('mode'), PeriodReport::MODES) ? (string) $request->query('mode') : 'hari';
        $pd = PeriodReport::build($mode, 'orders', auth()->user()->partner, $shop->id, $request->query('p'));
        if ($request->boolean('export')) {
            return response(PeriodReport::csv($pd), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="penjualan-'.$mode.'-'.now()->format('Ymd-His').'.csv"',
            ]);
        }

        return view('partner.report.index', $pd + [
            'period' => $period,
            'periods' => self::PERIODS,
            'revenue' => (int) $completed()->sum('total'),
            'commission' => (int) $completed()->sum('commission_amount'),
            'commissionUnpaid' => (int) Order::where('shop_id', $shop->id)->where('status', 'completed')->whereNull('commission_paid_at')->sum('commission_amount'),
            'ordersDone' => $orderIds->count(),
            'itemsSold' => (int) OrderItem::whereIn('order_id', $orderIds)->sum('qty'),
            'daily' => $daily,
            'maxDaily' => (int) max(1, $daily->max('revenue') ?? 1),
            'top' => OrderItem::whereIn('order_id', $orderIds)
                ->selectRaw('product_name, SUM(qty) as qty, SUM(subtotal) as revenue')
                ->groupBy('product_name')->orderByDesc('revenue')->take(5)->get(),
            'statusCounts' => Order::where('shop_id', $shop->id)
                ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    /** Rekap per hari / minggu / bulan / tahun untuk semua jenis mitra. */
    public function periodic(Request $request)
    {
        $partner = auth()->user()->partner;
        abort_unless($partner && $partner->isApproved(), 403);
        $kind = PeriodReport::kindFor($partner);
        $shopId = null;
        if ($kind === 'orders') {
            $shopId = $partner->shop?->id;
            abort_unless($shopId, 403);
        }
        $mode = array_key_exists((string) $request->query('mode'), PeriodReport::MODES) ? (string) $request->query('mode') : 'hari';
        $data = PeriodReport::build($mode, $kind, $partner, $shopId, $request->query('p'));

        if ($request->boolean('export')) {
            return response(PeriodReport::csv($data), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="laporan-'.$mode.'-'.now()->format('Ymd-His').'.csv"',
            ]);
        }

        return view('partner.report.periodic', $data + ['partner' => $partner]);
    }
}
