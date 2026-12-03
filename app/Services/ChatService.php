<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class ChatService
{
    private static array $unread = [];

    /** Jumlah pesan belum dibaca untuk $user (hasil di-memo per permintaan). */
    public static function unread(?User $user): int
    {
        if (! $user || $user->isAdmin()) {
            return 0;
        }

        return self::$unread[$user->id] ??= Message::whereNull('read_at')->where('user_id', '!=', $user->id)
            ->whereHas('conversation', fn ($c) => $c->where('buyer_id', $user->id)->orWhere('other_id', $user->id))
            ->count();
    }

    /** Cari atau buat percakapan toko untuk sebuah pesanan atau langsung ke toko. Mengembalikan null bila tidak berhak. */
    public function forStore(User $actor, ?Order $order, ?Shop $shop): ?Conversation
    {
        if ($order) {
            $order->loadMissing('shop.partner.user');
            $sellerUser = $order->shop->partner->user;
            if (! in_array($actor->id, [$order->user_id, $sellerUser->id], true)) {
                return null;
            }

            return $this->find('store', $order->user_id, $sellerUser->id, $order->id, 'Pesanan '.$order->code.' · '.$order->shop->name);
        }

        if ($shop && $actor->role === 'buyer') {
            $shop->loadMissing('partner.user');

            return $this->find('store', $actor->id, $shop->partner->user_id, null, 'Tanya toko '.$shop->name);
        }

        return null;
    }

    /** Percakapan pembeli dengan kurir mitra yang membawa paketnya. */
    public function forCourier(User $actor, Order $order): ?Conversation
    {
        $order->loadMissing('shipment.courierPartner');
        $courierUserId = $order->shipment?->courierPartner?->user_id;
        if (! $courierUserId || ! in_array($actor->id, [$order->user_id, $courierUserId], true)) {
            return null;
        }

        return $this->find('courier', $order->user_id, $courierUserId, $order->id, 'Pengiriman '.$order->code);
    }

    /** Percakapan penjual dengan kurir mitra yang membawa paketnya (koordinasi pengiriman dan setoran COD). */
    public function forLogistics(User $actor, Order $order): ?Conversation
    {
        $order->loadMissing('shop.partner.user', 'shipment.courierPartner');
        $sellerUserId = $order->shop->partner->user_id;
        $courierUserId = $order->shipment?->courierPartner?->user_id;
        if (! $courierUserId || ! in_array($actor->id, [$sellerUserId, $courierUserId], true)) {
            return null;
        }

        return $this->find('logistik', $sellerUserId, $courierUserId, $order->id, 'Pengiriman '.$order->code.' · penjual dan kurir');
    }

    private function find(string $kind, int $buyerId, int $otherId, ?int $orderId, string $subject): Conversation
    {
        return Conversation::firstOrCreate(
            ['kind' => $kind, 'buyer_id' => $buyerId, 'other_id' => $otherId, 'order_id' => $orderId],
            ['subject' => $subject, 'last_message_at' => now()]
        );
    }

    public function send(Conversation $c, User $author, string $body, ?UploadedFile $image = null, ?string $kind = null): Message
    {
        $isAdmin = $author->isAdmin() && ! $c->includes($author);

        // Pengaman klik ganda: pesan identik dari pengirim yang sama dalam 3 detik dianggap satu pesan.
        $dup = $image ? null : Message::where('conversation_id', $c->id)->where('user_id', $author->id)->where('body', $body)
            ->where('created_at', '>=', now()->subSeconds(3))->latest('id')->first();
        if ($dup) {
            return $dup;
        }
        $imagePath = $image ? $image->store('chat/'.$c->id, 'local') : null; // privat: hanya peserta dan admin

        // Beri tahu lawan bicara hanya bila belum ada pesan kita yang menunggu dibaca (hindari spam notifikasi).
        $alreadyPending = Message::where('conversation_id', $c->id)->where('user_id', $author->id)->whereNull('read_at')->exists();

        $m = Message::create([
            'conversation_id' => $c->id, 'user_id' => $author->id, 'body' => $body,
            'image_path' => $imagePath, 'kind' => $kind,
            'is_admin' => $isAdmin, 'created_at' => now(),
        ]);
        $c->update(['last_message_at' => now()]);

        if (! $alreadyPending || $kind) {
            $targets = $isAdmin ? [$c->buyer, $c->other] : [$c->counterpart($author)];
            foreach ($targets as $t) {
                Notifier::to($t, 'Pesan baru'.($isAdmin ? ' dari Admin Lokaloka' : ' dari '.$author->display_name), mb_substr($body !== '' ? $body : 'Mengirim foto', 0, 90), route('chat.show', $c->id, false), 'chat');
            }
        }

        return $m;
    }

    /** Tandai terbaca semua pesan dari lawan bicara. Admin yang memantau tidak menandai terbaca. */
    public function markRead(Conversation $c, User $viewer): void
    {
        if ($c->includes($viewer)) {
            Message::where('conversation_id', $c->id)->where('user_id', '!=', $viewer->id)->whereNull('read_at')->update(['read_at' => now()]);
            unset(self::$unread[$viewer->id]);
        }
    }
}
