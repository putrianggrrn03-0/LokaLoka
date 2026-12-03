<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

/** Dasbor kurir mitra Lokaloka: paket yang ditugaskan, pembaruan status, kontak penerima. */
class ShipmentController extends Controller
{
    private function partnerId(): int
    {
        $p = auth()->user()->partner;
        abort_unless($p && $p->type === 'logistics', 403);

        return $p->id;
    }

    private function own(Shipment $shipment): Shipment
    {
        abort_unless($shipment->courier_partner_id === $this->partnerId(), 404);

        return $shipment;
    }

    public function index(Request $request)
    {
        $pid = $this->partnerId();
        $filter = $request->query('status', 'aktif');

        $query = Shipment::where('courier_partner_id', $pid)->with('order.shop')->latest('updated_at');
        if ($filter === 'aktif') {
            $query->whereNotIn('status', ['delivered', 'returned']);
        } elseif (isset(Shipment::STATUS[$filter])) {
            $query->where('status', $filter);
        }

        return view('partner.shipments.index', [
            'shipments' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'counts' => Shipment::where('courier_partner_id', $pid)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Shipment $shipment)
    {
        $this->own($shipment)->load(['order.items', 'order.shop', 'order.user', 'events.actor']);

        return view('partner.shipments.show', ['shipment' => $shipment, 'order' => $shipment->order]);
    }

    public function update(Request $request, Shipment $shipment, ShipmentService $service)
    {
        $this->own($shipment);

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Shipment::FLOW)],
            'note' => ['nullable', 'string', 'max:255', new \App\Rules\NoLinks],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        if (in_array($data['status'], ['failed', 'returned'], true) && blank($data['note'] ?? null)) {
            return back()->withErrors(['note' => 'Isi alasan untuk status gagal diantar / dikembalikan.'])->withInput();
        }

        if (! $service->update($shipment, $data['status'], $data['note'] ?? null, $data['location'] ?? null, $request->user())) {
            return back()->with('error', 'Pengiriman ini sudah selesai dan tidak bisa diubah lagi.');
        }

        return back()->with('success', 'Status pengiriman diperbarui. Pembeli sudah diberi tahu.');
    }
}
