<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    private function shopId(): int
    {
        return (int) auth()->user()->partner->shop->id;
    }

    private function own(Complaint $complaint): Complaint
    {
        abort_unless($complaint->shop_id === $this->shopId(), 404);

        return $complaint;
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = Complaint::where('shop_id', $this->shopId())->with('order', 'user')->latest();
        if (isset(Complaint::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('complaints.partner-index', [
            'complaints' => $query->paginate(10)->withQueryString(),
            'status' => $status,
            'counts' => Complaint::where('shop_id', $this->shopId())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Complaint $complaint)
    {
        $this->own($complaint);

        return view('complaints.show', [
            'complaint' => $complaint->load('order', 'shop', 'user', 'messages.user'),
            'viewer' => 'seller',
            'back' => route('partner.complaints.index'),
        ]);
    }

    public function reply(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $this->own($complaint);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1500', new \App\Rules\NoLinks]]);

        return $svc->reply($complaint, $request->user(), 'seller', $data['body'])
            ? back()->with('success', 'Pesan terkirim.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }

    public function agree(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $this->own($complaint);

        return $svc->sellerAgree($complaint, $request->user())
            ? back()->with('success', 'Anda menyetujui pengembalian dana. Pesanan dibatalkan dan admin memproses refund.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }

    public function dispute(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $this->own($complaint);
        $data = $request->validate(['body' => ['required', 'string', 'min:15', 'max:1500', new \App\Rules\NoLinks]], [
            'body.min' => 'Jelaskan alasan sanggahan minimal 15 karakter.',
        ]);

        return $svc->sellerDispute($complaint, $request->user(), $data['body'])
            ? back()->with('success', 'Sanggahan terkirim. Admin akan memutuskan.')
            : back()->with('error', 'Komplain ini sudah tidak bisa disanggah.');
    }
}
