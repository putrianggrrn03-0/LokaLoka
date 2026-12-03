<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Partner;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    /** Penjual menyerahkan pesanan: kurir mitra Lokaloka (resi dibuat otomatis) atau kurir lain (resi manual). */
    public function ship(Order $order, ?Partner $courier, string $courierName, ?string $tracking, User $actor): Shipment
    {
        return DB::transaction(function () use ($order, $courier, $courierName, $tracking, $actor) {
            $tracking = $courier ? $this->newTracking() : (string) $tracking;

            // Kirim ulang: tutup pengiriman lama yang gagal supaya tidak muncul lagi di daftar kurir.
            Shipment::where('order_id', $order->id)->where('status', 'failed')->get()->each(function (Shipment $old) use ($actor) {
                $old->update(['status' => 'returned', 'note' => 'Ditutup: penjual mengirim ulang paket']);
                $this->log($old, 'returned', 'Ditutup: penjual mengirim ulang paket', null, $actor);
            });

            $shipment = Shipment::create([
                'order_id' => $order->id,
                'courier_partner_id' => $courier?->id,
                'courier_name' => $courierName,
                'tracking_number' => $tracking,
                'status' => $courier ? 'ready' : 'in_transit',
                'note' => $courier ? 'Menunggu kurir menjemput paket' : 'Paket diserahkan ke kurir',
            ]);

            $this->log($shipment, $shipment->status, $shipment->note, $order->shop->city, $actor);

            $update = ['status' => 'shipped', 'courier' => $courierName, 'tracking_number' => $tracking, 'shipped_at' => now(), 'delivered_at' => null];
            if ($courier) {
                // Kurir mitra mendapat ongkir (tarif kotor, termasuk bagian yang digratiskan toko). Hanya untuk bayar online,
                // karena uangnya dipegang platform; COD/transfer manual diterima langsung oleh penjual.
                $gross = $order->isGateway() ? (int) $order->shipping_cost + (int) $order->shipping_subsidy : 0;
                $rate = max(0.0, min(100.0, (float) config('lokaloka.courier_commission_percent')));
                $update += [
                    'courier_partner_id' => $courier->id,
                    'courier_fee' => $gross,
                    'courier_commission' => (int) round($gross * $rate / 100),
                ];
            } else {
                // Kurir non-mitra (atau kirim ulang dengan kurir lain): ongkir tetap untuk penjual.
                $update += ['courier_partner_id' => null, 'courier_fee' => 0, 'courier_commission' => 0];
            }
            $order->update($update);

            Notifier::to($order->user, 'Pesanan dikirim · '.$order->code, $courierName.' · resi '.$tracking, route('orders.show', $order->code, false), 'order');
            if ($courier) {
                Notifier::to($courier->user, 'Paket baru untuk dijemput · '.$tracking, 'Dari toko '.$order->shop->name.' ('.$order->shop->city.') ke '.$order->ship_city.'.', route('partner.shipments.show', $shipment->id, false), 'shipment');
            }

            return $shipment;
        });
    }

    /** Tambah riwayat status. Mengembalikan false bila status tidak valid atau pengiriman sudah final. */
    public function update(Shipment $shipment, string $status, ?string $note, ?string $location, ?User $actor): bool
    {
        if (! isset(Shipment::STATUS[$status]) || $shipment->isFinal()) {
            return false;
        }

        $order = $shipment->order()->with(['user', 'shop.partner.user'])->first();

        DB::transaction(function () use ($shipment, $status, $note, $location, $actor, $order) {
            $data = ['status' => $status, 'note' => $note];
            if ($status === 'picked_up' && ! $shipment->picked_up_at) {
                $data['picked_up_at'] = now();
            }
            if ($status === 'delivered') {
                $data['delivered_at'] = now();
                $order->update(['delivered_at' => now()]);
            }
            $shipment->update($data);
            $this->log($shipment, $status, $note, $location, $actor);
        });

        $label = Shipment::STATUS[$status][0];
        $url = route('orders.show', $order->code, false);
        Notifier::to($order->user, $label.' · '.$order->code, ($note ?: 'Resi '.$shipment->tracking_number), $url, 'shipment');

        if ($status === 'delivered') {
            Notifier::to($order->user, 'Paket tiba · '.$order->code, 'Periksa barang Anda, lalu tekan "Pesanan diterima". Jika ada masalah, hubungi toko atau laporkan kendala.', $url, 'shipment');
            Notifier::to($order->shop->partner->user, 'Paket terkirim · '.$order->code, 'Paket sudah diterima pembeli.', route('partner.orders.show', $order->code, false), 'shipment');
        } elseif (in_array($status, ['failed', 'returned'], true)) {
            Notifier::to($order->user, ($status === 'failed' ? 'Paket gagal diantar' : 'Paket dikembalikan ke penjual').' · '.$order->code, 'Penjual akan mengirim ulang paket atau mengembalikan dana Anda. Jika tidak ada kabar, ajukan komplain di halaman pesanan.', $url, 'shipment');
            Notifier::to($order->shop->partner->user, ($status === 'failed' ? 'Gagal diantar' : 'Paket dikembalikan').' · '.$order->code, ($note ? $note.' ' : '').'Buka pesanan, lalu pilih: kirim ulang paket atau kembalikan dana ke pembeli.', route('partner.orders.show', $order->code, false), 'shipment');
            Notifier::toAdmins('Kendala pengiriman · '.$order->code, ($status === 'failed' ? 'Gagal diantar' : 'Dikembalikan').': '.($note ?: '-'), route('admin.orders.show', $order->code, false), 'shipment');
        }

        return true;
    }

    private function log(Shipment $shipment, string $status, ?string $note, ?string $location, ?User $actor): void
    {
        ShipmentEvent::create([
            'shipment_id' => $shipment->id, 'status' => $status, 'note' => $note,
            'location' => $location, 'actor_id' => $actor?->id, 'created_at' => now(),
        ]);
    }

    private function newTracking(): string
    {
        do {
            $code = 'LKX'.now()->format('ymd').Str::upper(Str::random(6));
        } while (Shipment::where('tracking_number', $code)->exists());

        return $code;
    }
}
