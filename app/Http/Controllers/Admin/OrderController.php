<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /** Query pesanan dengan filter yang sama untuk daftar dan ekspor CSV. */
    private function filtered(Request $request)
    {
        $query = Order::with(['user', 'shop'])->latest();

        $status = $request->query('status');
        if (isset(Order::STATUS[$status])) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->paginate(15)->withQueryString(),
            'status' => $request->query('status'),
            'search' => trim((string) $request->query('q', '')),
            'counts' => Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['user', 'shop.partner', 'items', 'shipment.events']);

        return view('admin.orders.show', compact('order'));
    }

    /** Bukti transfer, untuk membantu menyelesaikan sengketa. Berkas privat, hanya admin/pembeli/penjual terkait yang bisa melihat. */
    public function proofImage(Order $order)
    {
        abort_unless($order->payment_proof_path && Storage::disk('local')->exists($order->payment_proof_path), 404);

        return Storage::disk('local')->response($order->payment_proof_path);
    }

    /** Intervensi admin: batalkan pesanan (stok dikembalikan). Pesanan yang sudah dikirim/selesai tidak bisa dibatalkan. */
    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        if (! $orders->cancel($order->load('items'), 'Dibatalkan admin: '.$data['reason'])) {
            return back()->with('error', 'Pesanan pada status ini tidak bisa dibatalkan.');
        }

        \App\Services\Notifier::to($order->user, 'Pesanan dibatalkan · '.$order->code, 'Dibatalkan admin: '.$data['reason'], route('orders.show', $order->code, false), 'order');
        \App\Services\Notifier::to($order->shop->partner->user, 'Pesanan dibatalkan · '.$order->code, 'Dibatalkan admin: '.$data['reason'], route('partner.orders.show', $order->code, false), 'order');
        AdminLog::record('order.cancel', "Membatalkan pesanan {$order->code}: {$data['reason']}", 'order', $order->id);

        return back()->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }

    /** Ekspor CSV (dibuka lancar di Excel). Sel yang diawali = + - @ diberi tanda kutip agar tidak dieksekusi sebagai rumus. */
    public function export(Request $request)
    {
        $filename = 'pesanan-lokaloka-'.now()->format('Ymd-His').'.csv';
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal', 'Pembeli', 'Email', 'Toko', 'Status', 'Subtotal', 'Ongkir', 'Total', 'Kurir', 'No. resi']);

            $safe = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;

            $query->chunk(200, function ($rows) use ($out, $safe) {
                foreach ($rows as $o) {
                    fputcsv($out, [
                        $o->code,
                        $o->created_at->format('Y-m-d H:i'),
                        $safe($o->user->name),
                        $safe($o->user->email),
                        $safe($o->shop->name),
                        $o->status_label,
                        $o->subtotal,
                        $o->shipping_cost,
                        $o->total,
                        $safe($o->courier),
                        $safe($o->tracking_number),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
