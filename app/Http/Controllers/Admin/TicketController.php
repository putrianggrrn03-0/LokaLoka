<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;

/** Admin sebagai customer service: tangani tiket, teruskan keluhan ke pihak terkait, selesaikan kendala. */
class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'aktif');
        $cat = (string) $request->query('kategori', '');
        $q = trim((string) $request->query('q', ''));
        $mine = $request->boolean('milik_saya');

        $tickets = Ticket::with(['user', 'against', 'assignee', 'order'])
            ->when($status === 'aktif', fn ($t) => $t->whereNotIn('status', ['resolved', 'closed']))
            ->when(isset(Ticket::STATUS[$status]), fn ($t) => $t->where('status', $status))
            ->when(isset(Ticket::CATEGORIES[$cat]), fn ($t) => $t->where('category', $cat))
            ->when($mine, fn ($t) => $t->where('assigned_to', $request->user()->id))
            ->when($q !== '', fn ($t) => $t->where(fn ($w) => $w->where('code', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))))
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")
            ->latest('last_activity_at')
            ->paginate(20)->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets, 'status' => $status, 'category' => $cat, 'search' => $q, 'mine' => $mine,
            'counts' => Ticket::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'against', 'assignee', 'order.user', 'order.shop.partner.user', 'order.shipment.courierPartner.user']);
        $msgs = $ticket->messages()->with('user')->orderBy('id')->get()->groupBy('channel');

        // Pihak yang bisa dituju keluhan: peserta pesanan (pembeli, toko, kurir).
        $parties = collect();
        if ($ticket->order) {
            $parties->push(['user' => $ticket->order->user, 'role' => 'Pembeli']);
            $parties->push(['user' => $ticket->order->shop->partner->user, 'role' => 'Toko '.$ticket->order->shop->name]);
            if ($c = $ticket->order->shipment?->courierPartner?->user) {
                $parties->push(['user' => $c, 'role' => 'Kurir '.$ticket->order->shipment->courier_name]);
            }
        }

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'reporterMsgs' => $msgs->get('reporter', collect()),
            'otherMsgs' => $msgs->get('other', collect()),
            'internalMsgs' => $msgs->get('internal', collect()),
            'parties' => $parties->filter(fn ($p) => $p['user'] && $p['user']->id !== $ticket->user_id)->values(),
        ]);
    }

    public function reply(Request $request, Ticket $ticket, TicketService $svc)
    {
        $data = $request->validate([
            'channel' => ['required', 'in:reporter,other,internal'],
            'body' => ['required', 'string', 'min:2', 'max:3000', new \App\Rules\NoLinks],
        ]);

        if ($data['channel'] === 'other' && ! $ticket->against_user_id) {
            return back()->with('error', 'Belum ada pihak terkait. Teruskan keluhan ke seseorang terlebih dulu.');
        }

        $svc->post($ticket, $request->user(), $data['channel'], trim($data['body']), true);

        return back()->with('success', $data['channel'] === 'internal' ? 'Catatan internal disimpan.' : 'Balasan terkirim.');
    }

    public function forward(Request $request, Ticket $ticket, TicketService $svc)
    {
        $data = $request->validate([
            'target_id' => ['nullable', 'integer'],
            'target_email' => ['nullable', 'email'],
            'body' => ['required', 'string', 'min:5', 'max:3000', new \App\Rules\NoLinks],
        ]);

        $target = $data['target_id'] ?? null ? User::find($data['target_id']) : (($data['target_email'] ?? null) ? User::where('email', $data['target_email'])->first() : null);
        if (! $target || $target->isAdmin() || $target->id === $ticket->user_id) {
            return back()->withErrors(['target_id' => 'Pilih pihak terkait yang valid (bukan pelapor/admin).'])->withInput();
        }

        $svc->forward($ticket, $request->user(), $target, trim($data['body']));
        AdminLog::record('ticket.forward', "Meneruskan keluhan tiket {$ticket->code} ke {$target->name}", 'ticket', $ticket->id);

        return back()->with('success', 'Keluhan diteruskan ke '.$target->name.'. Mereka bisa membalas di Pusat Bantuan.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Ticket::STATUS))],
            'priority' => ['required', 'in:'.implode(',', array_keys(Ticket::PRIORITY))],
        ]);
        $ticket->update($data + ['last_activity_at' => now()]);

        return back()->with('success', 'Tiket diperbarui.');
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $ticket->update(['assigned_to' => $request->user()->id, 'status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status]);

        return back()->with('success', 'Tiket ini sekarang Anda tangani.');
    }

    public function resolve(Request $request, Ticket $ticket, TicketService $svc)
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000', new \App\Rules\NoLinks]]);
        $svc->resolve($ticket->load(['user', 'against']), $request->user(), trim($data['note']));
        AdminLog::record('ticket.resolve', "Menyelesaikan tiket {$ticket->code}", 'ticket', $ticket->id);

        return back()->with('success', 'Tiket diselesaikan dan pihak terkait diberi tahu.');
    }

    public function reopen(Ticket $ticket)
    {
        $ticket->update(['status' => 'in_progress', 'resolved_at' => null, 'last_activity_at' => now()]);

        return back()->with('success', 'Tiket dibuka kembali.');
    }
}
