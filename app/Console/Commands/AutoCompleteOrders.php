<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Notifier;
use App\Services\OrderService;
use Illuminate\Console\Command;

class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:autocomplete';

    protected $description = 'Selesaikan otomatis pesanan berstatus dikirim yang tidak dikonfirmasi pembeli setelah beberapa hari';

    public function handle(OrderService $orders): int
    {
        $days = (int) config('lokaloka.auto_complete_days');
        if ($days < 1) {
            $this->info('Auto-selesai dimatikan.');

            return self::SUCCESS;
        }

        $count = 0;
        Order::where('status', 'shipped')->whereNotNull('shipped_at')
            ->where(fn ($q) => $q->whereDoesntHave('shipment')->orWhereHas('shipment', fn ($s) => $s->where('status', 'delivered')))
            ->whereDoesntHave('complaints', fn ($c) => $c->whereIn('status', \App\Models\Complaint::ACTIVE))
            ->whereRaw('COALESCE(delivered_at, shipped_at) < ?', [now()->subDays($days)])
            ->with(['user', 'shop.partner.user'])
            ->chunkById(100, function ($batch) use ($orders, &$count) {
                foreach ($batch as $order) {
                    $orders->complete($order);
                    $count++;
                    Notifier::to($order->user, 'Pesanan otomatis selesai · '.$order->code, 'Pesanan dianggap diterima karena tidak ada konfirmasi. Anda tetap bisa memberi ulasan.', route('orders.show', $order->code, false), 'order');
                    Notifier::to($order->shop->partner->user, 'Pesanan selesai otomatis · '.$order->code, 'Pembeli tidak mengonfirmasi dalam '.config('lokaloka.auto_complete_days').' hari, sehingga pesanan diselesaikan sistem.', route('partner.orders.show', $order->code, false), 'order');
                }
            });

        $this->info("{$count} pesanan diselesaikan otomatis.");

        return self::SUCCESS;
    }
}
