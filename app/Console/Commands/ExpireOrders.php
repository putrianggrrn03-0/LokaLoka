<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Tandai kode bayar kedaluwarsa, dan batalkan pesanan yang belum dibayar melewati batas waktu (stok dikembalikan)';

    public function handle(OrderService $orders, PaymentService $payments): int
    {
        $payments->expireDue();
        $count = 0;

        Order::where('status', 'pending_payment')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->with(['items', 'user', 'shop.partner.user', 'payment'])
            ->chunkById(100, function ($batch) use ($orders, &$count) {
                foreach ($batch as $order) {
                    $hours = (int) config('lokaloka.order_expiry_hours');
                    if ($orders->cancel($order, "Kedaluwarsa: tidak dibayar dalam {$hours} jam")) {
                        $count++;
                        Notifier::to($order->user, 'Pesanan kedaluwarsa · '.$order->code,
                            'Pesanan dibatalkan otomatis karena belum dibayar. Stok dikembalikan; Anda bisa memesan ulang.',
                            route('orders.show', $order->code, false), 'order');
                        Notifier::to($order->shop->partner->user, 'Pesanan kedaluwarsa · '.$order->code,
                            'Pembeli tidak membayar tepat waktu. Pesanan dibatalkan dan stok dikembalikan.',
                            route('partner.orders.show', $order->code, false), 'order');
                    }
                }
            });

        $this->info("{$count} pesanan kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
