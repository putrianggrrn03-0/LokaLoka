<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\User;
use App\Support\PeriodReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public const PERIODS = ['7' => '7 hari', '30' => '30 hari', '90' => '90 hari', 'semua' => 'Semua'];

    public function index(Request $request)
    {
        $period = array_key_exists((string) $request->query('periode'), self::PERIODS) ? (string) $request->query('periode') : '30';
        $from = $period === 'semua' ? null : now()->subDays((int) $period - 1)->startOfDay();

        // Nilai transaksi (GMV) dihitung dari pesanan SELESAI saja.
        $completed = fn () => Order::where('status', 'completed')
            ->when($from, fn ($q) => $q->where('completed_at', '>=', $from));

        $orderIds = $completed()->pluck('id');

        $daily = $completed()
            ->selectRaw('DATE(completed_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')->orderBy('day')->get()->take(-31)->values();

        $mode = array_key_exists((string) $request->query('mode'), PeriodReport::MODES) ? (string) $request->query('mode') : 'hari';
        $pd = PeriodReport::build($mode, 'orders', null, null, $request->query('p'));
        if ($request->boolean('export')) {
            return response(PeriodReport::csv($pd), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="pendapatan-'.$mode.'-'.now()->format('Ymd-His').'.csv"',
            ]);
        }
        $range = PeriodReport::range($mode, $request->query('p')) ?? [$pd['windowFrom'], now()];
        $pd['full'] = PeriodReport::platform($range[0], $range[1]);

        return view('admin.report.index', $pd + [
            'period' => $period,
            'periods' => self::PERIODS,
            'gmv' => (int) $completed()->sum('total'),
            'ordersDone' => $orderIds->count(),
            'itemsSold' => (int) OrderItem::whereIn('order_id', $orderIds)->sum('qty'),
            'ordersCreated' => Order::when($from, fn ($q) => $q->where('created_at', '>=', $from))->count(),
            'newBuyers' => User::where('role', 'buyer')->when($from, fn ($q) => $q->where('created_at', '>=', $from))->count(),
            'newPartners' => Partner::when($from, fn ($q) => $q->where('created_at', '>=', $from))->count(),
            'daily' => $daily,
            'maxDaily' => (int) max(1, $daily->max('revenue') ?? 1),
            'topShops' => $completed()
                ->selectRaw('shop_id, SUM(total) as revenue, COUNT(*) as orders')
                ->groupBy('shop_id')->orderByDesc('revenue')->with('shop')->take(5)->get(),
            'topProducts' => OrderItem::whereIn('order_id', $orderIds)
                ->selectRaw('product_name, SUM(qty) as qty, SUM(subtotal) as revenue')
                ->groupBy('product_name')->orderByDesc('revenue')->take(5)->get(),
            'statusCounts' => Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'partnerCounts' => Partner::selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type'),
        ]);
    }

    /** Pesanan & pendapatan per hari / minggu / bulan / tahun + ringkasan lengkap. */
    public function periodic(Request $request)
    {
        $mode = array_key_exists((string) $request->query('mode'), PeriodReport::MODES) ? (string) $request->query('mode') : 'hari';
        $data = PeriodReport::build($mode, 'orders', null, null, $request->query('p'));

        if ($request->boolean('export')) {
            return response(PeriodReport::csv($data), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="pendapatan-'.$mode.'-'.now()->format('Ymd-His').'.csv"',
            ]);
        }

        // Ringkasan lengkap: periode yang dipilih, atau seluruh rentang tabel.
        $range = PeriodReport::range($mode, $request->query('p')) ?? [$data['windowFrom'], now()];
        $data['full'] = PeriodReport::platform($range[0], $range[1]);

        return view('admin.report.periodic', $data);
    }
}
