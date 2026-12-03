<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = Complaint::with('order', 'user', 'shop')->latest();
        if (isset(Complaint::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('complaints.admin-index', [
            'complaints' => $query->paginate(12)->withQueryString(),
            'status' => $status,
            'counts' => Complaint::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Complaint $complaint)
    {
        return view('complaints.show', [
            'complaint' => $complaint->load('order', 'shop', 'user', 'messages.user'),
            'viewer' => 'admin',
            'back' => route('admin.complaints.index'),
        ]);
    }

    public function reply(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1500']]);

        return $svc->reply($complaint, $request->user(), 'admin', $data['body'])
            ? back()->with('success', 'Pesan terkirim ke pembeli dan penjual.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }

    public function resolve(Request $request, Complaint $complaint, ComplaintService $svc)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:refund,reject'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ], ['note.min' => 'Tulis alasan keputusan minimal 10 karakter; pembeli dan penjual akan membacanya.']);

        return $svc->adminDecide($complaint, $request->user(), $data['decision'], $data['note'])
            ? redirect()->route('admin.complaints.show', $complaint->code)->with('success', $data['decision'] === 'refund' ? 'Komplain disetujui. Pesanan dibatalkan dan masuk daftar refund.' : 'Komplain ditolak.')
            : back()->with('error', 'Komplain ini sudah ditutup.');
    }
}
