<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\CourierPayout;
use App\Models\Order;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourierPayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'requested');

        $query = CourierPayout::with(['partner', 'orders'])->latest();
        if (isset(CourierPayout::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('admin.courier-payouts.index', [
            'payouts' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => CourierPayout::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function pay(Request $request, CourierPayout $payout)
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:120'], 'admin_note' => ['nullable', 'string', 'max:300']]);
        if ($payout->status !== 'requested') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $payout->update(['status' => 'paid', 'processed_at' => now(), 'reference' => $data['reference'], 'admin_note' => $data['admin_note'] ?? null]);
        AdminLog::record('courier_payout.paid', 'Menandai pencairan kurir Rp '.number_format($payout->amount, 0, ',', '.')." ke {$payout->partner->business_name} sudah ditransfer", 'payout', $payout->id);
        Notifier::to($payout->partner->user, 'Pencairan dana ditransfer', 'Rp '.number_format($payout->amount, 0, ',', '.').' sudah ditransfer ke rekening Anda (ref. '.$payout->reference.').', route('partner.earnings.index', [], false), 'payout');

        return back()->with('success', 'Pencairan ditandai sudah ditransfer.');
    }

    public function reject(Request $request, CourierPayout $payout)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:300']]);
        if ($payout->status !== 'requested') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        DB::transaction(function () use ($payout, $data) {
            $payout->update(['status' => 'rejected', 'processed_at' => now(), 'admin_note' => $data['admin_note']]);
            Order::where('courier_payout_id', $payout->id)->update(['courier_payout_id' => null]);
        });

        AdminLog::record('courier_payout.rejected', "Menolak pencairan kurir {$payout->partner->business_name}: {$data['admin_note']}", 'payout', $payout->id);
        Notifier::to($payout->partner->user, 'Pencairan dana ditolak', $data['admin_note'].' Saldo dikembalikan dan bisa diajukan lagi.', route('partner.earnings.index', [], false), 'payout');

        return back()->with('success', 'Pengajuan ditolak dan saldo dikembalikan.');
    }
}
