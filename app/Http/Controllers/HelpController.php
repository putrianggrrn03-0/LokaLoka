<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;

/** Pusat bantuan untuk pembeli dan semua mitra: buat tiket, balas, pantau penanganan admin. */
class HelpController extends Controller
{
    private function mayView(Request $request, Ticket $t): string
    {
        $u = $request->user();
        if ($t->user_id === $u->id) {
            return 'reporter';
        }
        if ($t->against_user_id === $u->id) {
            return 'other';
        }
        abort(404);
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $tab = $request->query('tab') === 'terkait' ? 'terkait' : 'saya';

        $mine = Ticket::where('user_id', $u->id);
        $involved = Ticket::where('against_user_id', $u->id);

        return view('help.index', [
            'tab' => $tab,
            'tickets' => ($tab === 'saya' ? $mine : $involved)->with('order')->latest('last_activity_at')->paginate(15)->withQueryString(),
            'involvedCount' => (clone $involved)->whereNotIn('status', ['resolved', 'closed'])->count(),
            'mineCount' => (clone $mine)->whereNotIn('status', ['resolved', 'closed'])->count(),
        ]);
    }

    public function create(Request $request, TicketService $svc)
    {
        $u = $request->user();

        return view('help.create', [
            'orders' => $svc->orderOptions($u),
            'selectedOrder' => $request->query('pesanan'),
            'categories' => Ticket::CATEGORIES,
        ]);
    }

    public function store(Request $request, TicketService $svc)
    {
        $u = $request->user();
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Ticket::CATEGORIES))],
            'order' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'min:5', 'max:150', new \App\Rules\NoLinks],
            'message' => ['required', 'string', 'min:10', 'max:3000', new \App\Rules\NoLinks],
        ]);

        $order = $svc->orderFor($u, $data['order'] ?? null);
        if (! empty($data['order']) && ! $order) {
            return back()->withInput()->withErrors(['order' => 'Pesanan tidak ditemukan atau bukan milik Anda.']);
        }

        $ticket = $svc->open($u, $data, $order);

        return redirect()->route('help.show', $ticket->code)->with('success', 'Laporan diterima. Tim Lokaloka akan menanggapi di halaman ini.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        $side = $this->mayView($request, $ticket);
        $ticket->load(['order', 'user', 'against']);

        return view('help.show', [
            'ticket' => $ticket,
            'side' => $side,
            'messages' => $ticket->messages()->with('user')->where('channel', $side)->orderBy('id')->get(),
        ]);
    }

    public function reply(Request $request, Ticket $ticket, TicketService $svc)
    {
        $side = $this->mayView($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:3000', new \App\Rules\NoLinks]]);

        if ($ticket->status === 'closed') {
            return back()->with('error', 'Tiket sudah ditutup. Buat laporan baru bila masih ada kendala.');
        }

        $svc->post($ticket, $request->user(), $side, trim($data['body']), false);

        return back()->with('success', 'Balasan terkirim.');
    }

    public function close(Request $request, Ticket $ticket)
    {
        abort_unless($this->mayView($request, $ticket) === 'reporter', 403);
        $ticket->update(['status' => 'closed', 'last_activity_at' => now()]);

        return back()->with('success', 'Tiket ditutup. Terima kasih.');
    }
}
