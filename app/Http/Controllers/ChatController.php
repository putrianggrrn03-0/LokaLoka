<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Shop;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Chat pembeli ↔ toko, pembeli ↔ kurir, penjual ↔ kurir (termasuk bukti setoran COD). Admin dapat memantau dan menengahi. */
class ChatController extends Controller
{
    private function allowed(Request $request, Conversation $c): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $c->includes($u), 404);
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $q = trim((string) $request->query('q', ''));

        $query = Conversation::with(['buyer', 'other', 'order'])->latest('last_message_at');
        if ($u->isAdmin()) {
            $query->when($q !== '', fn ($c) => $c->whereHas('buyer', fn ($b) => $b->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orWhereHas('other', fn ($o) => $o->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orWhereHas('order', fn ($o) => $o->where('code', 'like', "%{$q}%")));
        } else {
            $query->where(fn ($c) => $c->where('buyer_id', $u->id)->orWhere('other_id', $u->id));
        }

        $convs = $query->paginate(20)->withQueryString();

        // Jumlah belum dibaca per percakapan untuk pengguna ini.
        $unread = \App\Models\Message::whereIn('conversation_id', $convs->pluck('id'))->whereNull('read_at')
            ->where('user_id', '!=', $u->id)->selectRaw('conversation_id, count(*) c')->groupBy('conversation_id')->pluck('c', 'conversation_id');

        return view('chat.index', ['convs' => $convs, 'unread' => $unread, 'search' => $q]);
    }

    public function open(Request $request, ChatService $chat)
    {
        $u = $request->user();
        $kind = $request->query('kind', 'store');
        $order = $request->filled('pesanan') || $request->filled('order') ? Order::where('code', (string) ($request->query('pesanan') ?? $request->query('order')))->first() : null;
        $shop = $request->filled('toko') ? Shop::where('slug', (string) $request->query('toko'))->first() : null;

        $conv = match ($kind) {
            'courier' => $order ? $chat->forCourier($u, $order) : null,
            'logistik' => $order ? $chat->forLogistics($u, $order) : null,
            default => $chat->forStore($u, $order, $shop),
        };

        if (! $conv) {
            return back()->with('error', 'Chat tidak tersedia untuk pesanan/toko ini.');
        }

        return redirect()->route('chat.show', $conv->id);
    }

    public function show(Request $request, Conversation $conversation, ChatService $chat)
    {
        $this->allowed($request, $conversation);
        $u = $request->user();
        $conversation->load(['buyer', 'other', 'order']);
        $chat->markRead($conversation, $u);

        $messages = $conversation->messages()->with('user')->orderBy('id')->take(200)->get();

        return view('chat.show', ['conv' => $conversation, 'messages' => $messages, 'me' => $u]);
    }

    public function send(Request $request, Conversation $conversation, ChatService $chat)
    {
        $this->allowed($request, $conversation);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:1000', 'required_without:image', new \App\Rules\NoLinks],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], ['body.required_without' => 'Tulis pesan atau pilih foto dulu.', 'image.max' => 'Ukuran foto maksimal 3 MB.', 'image.image' => 'File harus berupa foto.', 'image.mimes' => 'Foto harus JPG, PNG, atau WebP.']);

        $m = $chat->send($conversation, $request->user(), trim((string) ($data['body'] ?? '')), $request->file('image'));

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $m->id]);
        }

        return back();
    }

    /** Foto dalam chat bersifat privat: hanya peserta percakapan dan admin yang boleh melihat. */
    public function image(Request $request, Conversation $conversation, Message $message)
    {
        $this->allowed($request, $conversation);
        abort_unless($message->conversation_id === $conversation->id && $message->image_path && Storage::disk('local')->exists($message->image_path), 404);

        return Storage::disk('local')->response($message->image_path);
    }

    /** Kembalikan [order, shipment] bila $user adalah kurir mitra yang membawa paket pesanan COD ini. */
    private function courierCod(Request $request, Conversation $c): array
    {
        $u = $request->user();
        abort_unless($c->kind === 'logistik' && $c->other_id === $u->id, 403);
        $order = $c->order()->with('shipment.courierPartner')->first();
        abort_unless($order && $order->shipment && $order->shipment->courierPartner?->user_id === $u->id, 403);
        abort_unless($order->isCod() && $order->status === 'shipped', 422, 'Hanya untuk pesanan COD yang sedang dikirim.');

        return [$order, $order->shipment];
    }

    /** Kurir mengirim foto bukti transfer uang COD ke rekening penjual. */
    public function codProof(Request $request, Conversation $conversation, ChatService $chat)
    {
        $this->allowed($request, $conversation);
        [$order] = $this->courierCod($request, $conversation);
        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']], ['image.required' => 'Pilih foto bukti transfer dulu.', 'image.max' => 'Ukuran foto maksimal 3 MB.']);

        if ($order->cod_remit_confirmed_at) {
            return back()->with('error', 'Penjual sudah mengonfirmasi uang COD diterima.');
        }

        $amount = $order->cod_remit_due;
        $m = $chat->send($conversation, $request->user(), 'Bukti transfer uang COD Rp '.number_format($amount, 0, ',', '.').' ke rekening penjual untuk pesanan '.$order->code.'.', $request->file('image'), 'cod_proof');
        $order->update(['cod_remit_amount' => $amount, 'cod_remit_proof_path' => $m->image_path, 'cod_remitted_at' => now()]);

        return back()->with('success', 'Bukti transfer terkirim ke penjual.');
    }

    /** Kurir mengirim foto bukti paket sudah diterima pembeli; pengiriman otomatis ditandai terkirim. */
    public function receivedProof(Request $request, Conversation $conversation, ChatService $chat, \App\Services\ShipmentService $shipments)
    {
        $this->allowed($request, $conversation);
        $u = $request->user();
        abort_unless($conversation->kind === 'logistik' && $conversation->other_id === $u->id, 403);
        $order = $conversation->order()->with('shipment.courierPartner')->first();
        abort_unless($order && $order->shipment && $order->shipment->courierPartner?->user_id === $u->id && $order->status === 'shipped', 403);
        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']], ['image.required' => 'Pilih foto bukti paket diterima dulu.', 'image.max' => 'Ukuran foto maksimal 3 MB.']);

        $chat->send($conversation, $u, 'Paket pesanan '.$order->code.' sudah diterima pembeli (foto bukti terlampir).', $request->file('image'), 'received_proof');

        if (in_array($order->shipment->status, ['picked_up', 'in_transit', 'out_for_delivery'], true)) {
            $shipments->update($order->shipment, 'delivered', 'Bukti foto penerimaan dikirim kurir lewat chat', null, $u);
        }

        return back()->with('success', 'Bukti paket diterima terkirim. Pengiriman ditandai terkirim.');
    }

    /** Penjual mengonfirmasi uang COD dari kurir sudah masuk ke rekeningnya. */
    public function codConfirm(Request $request, Conversation $conversation, ChatService $chat)
    {
        $this->allowed($request, $conversation);
        $u = $request->user();
        abort_unless($conversation->kind === 'logistik' && $conversation->buyer_id === $u->id, 403);
        $order = $conversation->order;
        abort_unless($order && $order->isCod(), 404);

        if (! $order->cod_remitted_at) {
            return back()->with('error', 'Kurir belum mengirim bukti transfer.');
        }
        if ($order->cod_remit_confirmed_at) {
            return back()->with('error', 'Sudah dikonfirmasi sebelumnya.');
        }

        $order->update(['cod_remit_confirmed_at' => now()]);
        $chat->send($conversation, $u, 'Uang COD Rp '.number_format($order->cod_remit_amount, 0, ',', '.').' untuk pesanan '.$order->code.' sudah diterima penjual. Terima kasih!', null, 'cod_confirm');

        return back()->with('success', 'Penerimaan uang COD dikonfirmasi.');
    }

    /** Polling pesan baru (dipanggil JS tiap beberapa detik). */
    public function poll(Request $request, Conversation $conversation, ChatService $chat)
    {
        $this->allowed($request, $conversation);
        $u = $request->user();
        $after = (int) $request->query('after', 0);

        $new = $conversation->messages()->with('user')->where('id', '>', $after)->orderBy('id')->take(100)->get();
        if ($new->isNotEmpty()) {
            $chat->markRead($conversation, $u);
        }

        return response()->json($new->map(fn ($m) => [
            'id' => $m->id,
            'mine' => $m->user_id === $u->id,
            'admin' => (bool) $m->is_admin,
            'name' => $m->is_admin ? 'Admin Lokaloka' : $m->user->display_name,
            'body' => $m->body,
            'image' => $m->image_path ? route('chat.image', [$conversation->id, $m->id], false) : null,
            'time' => $m->created_at?->translatedFormat('d M, H:i'),
        ])->values());
    }
}
