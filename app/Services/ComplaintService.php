<?php

namespace App\Services;

use App\Models\AdminLog;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Komplain/retur: pembeli mengajukan sebelum "Pesanan diterima"; dana tetap ditahan sampai ada keputusan. */
class ComplaintService
{
    /** Pembeli boleh mengajukan komplain sekali per pesanan, setelah paket tiba atau gagal diantar. */
    public function eligible(Order $order): bool
    {
        if ($order->status !== 'shipped' || $order->complaints()->exists()) {
            return false;
        }
        $sh = $order->shipment;

        return ! $sh || in_array($sh->status, ['delivered', 'failed', 'returned'], true);
    }

    public function open(Order $order, User $buyer, string $reason, string $description, ?UploadedFile $photo): Complaint
    {
        $path = $photo ? \App\Support\Uploads::replace($photo, null, 'complaints') : null;

        $complaint = Complaint::create([
            'code' => Complaint::newCode(), 'order_id' => $order->id, 'user_id' => $buyer->id, 'shop_id' => $order->shop_id,
            'reason' => $reason, 'description' => $description, 'photo_path' => $path, 'status' => 'open',
        ]);

        Notifier::to($order->shop->partner->user, 'Komplain baru · '.$order->code, 'Pembeli mengajukan komplain: '.$complaint->reason_label.'. Tanggapi secepatnya.', route('partner.complaints.show', $complaint->code, false), 'order');
        Notifier::toAdmins('Komplain baru · '.$complaint->code, 'Pesanan '.$order->code.' dikomplain pembeli ('.$complaint->reason_label.').', route('admin.complaints.show', $complaint->code, false), 'order');

        return $complaint;
    }

    /** Tambah pesan ke percakapan komplain. Mengembalikan false bila komplain sudah ditutup. */
    public function reply(Complaint $complaint, User $actor, string $role, string $body): bool
    {
        if (! $complaint->isActive()) {
            return false;
        }
        ComplaintMessage::create(['complaint_id' => $complaint->id, 'user_id' => $actor->id, 'author_role' => $role, 'body' => $body]);

        $order = $complaint->order()->with('shop.partner.user')->first();
        $buyerUrl = route('complaints.show', $complaint->code, false);
        $sellerUrl = route('partner.complaints.show', $complaint->code, false);
        if ($role !== 'buyer') {
            Notifier::to($complaint->user, 'Balasan komplain · '.$order->code, 'Ada tanggapan baru dari '.($role === 'admin' ? 'admin' : 'penjual').'.', $buyerUrl, 'order');
        }
        if ($role !== 'seller') {
            Notifier::to($order->shop->partner->user, 'Balasan komplain · '.$order->code, 'Ada pesan baru di komplain '.$complaint->code.'.', $sellerUrl, 'order');
        }

        return true;
    }

    /** Penjual setuju mengembalikan dana. */
    public function sellerAgree(Complaint $complaint, User $seller): bool
    {
        return $this->resolveRefund($complaint, 'seller', 'Penjual menyetujui pengembalian dana.', $seller);
    }

    /** Penjual menyanggah: komplain naik ke admin untuk diputuskan. */
    public function sellerDispute(Complaint $complaint, User $seller, string $body): bool
    {
        $done = DB::transaction(function () use ($complaint) {
            $c = Complaint::whereKey($complaint->id)->lockForUpdate()->first();
            if ($c->status !== 'open') {
                return false;
            }
            $c->update(['status' => 'disputed']);

            return true;
        });
        if (! $done) {
            return false;
        }
        ComplaintMessage::create(['complaint_id' => $complaint->id, 'user_id' => $seller->id, 'author_role' => 'seller', 'body' => $body]);
        Notifier::to($complaint->user, 'Penjual menyanggah komplain', 'Admin akan memeriksa dan memutuskan. Anda bisa menambah bukti di halaman komplain.', route('complaints.show', $complaint->code, false), 'order');
        Notifier::toAdmins('Komplain disanggah penjual · '.$complaint->code, 'Mohon diputuskan oleh admin.', route('admin.complaints.show', $complaint->code, false), 'order');

        return true;
    }

    public function withdraw(Complaint $complaint): bool
    {
        $done = DB::transaction(function () use ($complaint) {
            $c = Complaint::whereKey($complaint->id)->lockForUpdate()->first();
            if (! $c->isActive()) {
                return false;
            }
            $c->update(['status' => 'withdrawn', 'resolved_at' => now(), 'resolved_by' => 'buyer', 'resolution_note' => 'Dicabut oleh pembeli.']);

            return true;
        });
        if ($done) {
            $order = $complaint->order()->with('shop.partner.user')->first();
            Notifier::to($order->shop->partner->user, 'Komplain dicabut · '.$order->code, 'Pembeli mencabut komplain. Pesanan berjalan seperti biasa.', route('partner.complaints.show', $complaint->code, false), 'order');
        }

        return $done;
    }

    /** Keputusan admin: 'refund' atau 'reject'. */
    public function adminDecide(Complaint $complaint, User $admin, string $decision, string $note): bool
    {
        if (! $complaint->isActive()) {
            return false;
        }
        ComplaintMessage::create(['complaint_id' => $complaint->id, 'user_id' => $admin->id, 'author_role' => 'admin', 'body' => $note]);

        if ($decision === 'refund') {
            $ok = $this->resolveRefund($complaint, 'admin', $note, $admin);
        } else {
            $ok = DB::transaction(function () use ($complaint, $note) {
                $c = Complaint::whereKey($complaint->id)->lockForUpdate()->first();
                if (! $c->isActive()) {
                    return false;
                }
                $c->update(['status' => 'rejected', 'resolved_at' => now(), 'resolved_by' => 'admin', 'resolution_note' => $note]);

                return true;
            });
            if ($ok) {
                $order = $complaint->order()->with('shop.partner.user')->first();
                Notifier::to($complaint->user, 'Komplain ditolak · '.$order->code, $note.' Pesanan dapat diselesaikan dengan menekan "Pesanan diterima".', route('complaints.show', $complaint->code, false), 'order');
                Notifier::to($order->shop->partner->user, 'Komplain ditolak admin · '.$order->code, 'Pesanan berjalan seperti biasa.', route('partner.complaints.show', $complaint->code, false), 'order');
            }
        }
        if ($ok) {
            AdminLog::record('complaint.'.$decision, 'Memutuskan komplain '.$complaint->code.': '.($decision === 'refund' ? 'dana dikembalikan' : 'ditolak'), 'order', $complaint->order_id);
        }

        return $ok;
    }

    private function resolveRefund(Complaint $complaint, string $by, string $note, User $actor): bool
    {
        $needed = false;
        $done = DB::transaction(function () use ($complaint, $by, $note, &$needed) {
            $c = Complaint::whereKey($complaint->id)->lockForUpdate()->first();
            if (! $c->isActive()) {
                return false;
            }
            $order = Order::whereKey($c->order_id)->lockForUpdate()->first();
            $needed = $order->isGateway() && $order->paid_at;

            $order->update([
                'status' => 'cancelled',
                'cancel_reason' => 'Komplain '.$c->code.' disetujui',
                'cancelled_at' => now(),
                'refund_status' => $needed ? 'needed' : $order->refund_status,
            ]);
            $c->update(['status' => 'refunded', 'resolved_at' => now(), 'resolved_by' => $by, 'resolution_note' => $note]);

            return true;
        });
        if (! $done) {
            return false;
        }

        $order = $complaint->order()->with('shop.partner.user')->first();
        $msg = $needed
            ? 'Dana Rp '.number_format($order->total, 0, ',', '.').' akan dikembalikan oleh admin ke metode pembayaran Anda.'
            : 'Pesanan COD: penjual mengembalikan uang Anda secara langsung.';
        Notifier::to($complaint->user, 'Komplain disetujui · '.$order->code, $msg, route('complaints.show', $complaint->code, false), 'order');
        Notifier::to($order->shop->partner->user, 'Komplain disetujui · '.$order->code, 'Pesanan dibatalkan dan dana dikembalikan ke pembeli.', route('partner.complaints.show', $complaint->code, false), 'order');
        if ($needed) {
            Notifier::toAdmins('Perlu refund · '.$order->code, 'Komplain '.$complaint->code.' disetujui. Lakukan refund lewat dashboard Midtrans lalu tandai selesai.', route('admin.payments.index', [], false), 'payment');
        }

        return true;
    }
}
