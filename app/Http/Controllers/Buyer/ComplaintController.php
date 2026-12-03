<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Order;
use App\Services\ComplaintService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    private function ownOrder(Order $order): Order
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return $order;
    }

    private function own(Complaint $complaint): Complaint
    {
        abort_unless($complaint->user_id === auth()->id(), 404);

        return $complaint;
    }

    public function index()
    {
        return view('complaints.buyer-index', [
            'complaints' => Complaint::where('user_id', auth()->id())->with('order', 'shop')->latest()->paginate(10),
        ]);
    }

    public function create(Order $order, ComplaintService $svc)
    {
        $this->ownOrder($order);
        if (! $svc->eligible($order)) {
            return redirect()->route('orders.show', $order->code)->with('error', 'Komplain hanya bisa diajukan sekali, setelah paket tiba dan sebelum Anda menekan "Pesanan diterima".');
        }

        return view('complaints.create', ['order' => $order->load('items', 'shop')]);
    }

    public function store(Request $request, Order $order, ComplaintService $svc)
    {
        $this->ownOrder($order);
        if (! $svc->eligible($order)) {
            return redirect()->route('orders.show', $order->code)->with('error', 'Komplain untuk pesanan ini tidak bisa diajukan.');
        }

        $data = $request->validate([
            'reason' => ['required', 'in:'.implode(',', array_keys(Complaint::REASONS))],
            'description' => ['required', 'string', 'min:15', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:3072'],
        ], [
            'description.min' => 'Jelaskan masalahnya minimal 15 karakter agar penjual dan admin paham.',
            'photo.image' => 'Bukti harus berupa foto (JPG/PNG).',
            'photo.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $complaint = $svc->open($order->load('shop.partner.user'), $request->user(), $data['reason'], $data['description'], $request->file('photo'));

        return redirect()->route('complaints.show', $complaint->code)->with('success', 'Komplain terkirim. Dana Anda tetap ditahan sampai ada keputusan.');
    }

    public function show(Complaint $complaint)
    {
        $this->own($complaint);

        return view('complaints.show', [
            'complaint' => $complaint->load('order', 'shop', 'messages.user'),
            'viewer' => 'buyer',
            'back' => route('complaints.index'),
        ]);
    }

    public function reply(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $this->own($complaint);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1500', new \App\Rules\NoLinks]]);

        return $svc->reply($complaint, $request->user(), 'buyer', $data['body'])
            ? back()->with('success', 'Pesan terkirim.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }

    public function withdraw(Complaint $complaint, ComplaintService $svc)
    {
        $this->own($complaint);

        return $svc->withdraw($complaint)
            ? redirect()->route('orders.show', $complaint->order->code)->with('success', 'Komplain dicabut. Anda bisa menekan "Pesanan diterima" bila barang sudah beres.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }
}
