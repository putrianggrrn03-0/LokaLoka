<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\CourierPayout;
use App\Models\Order;
use App\Models\Partner;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pendapatan ongkir mitra logistik dari pesanan bayar online (dana dipegang platform).
 * Siklus: paket diserahkan ke kurir (ditahan) → pesanan selesai (tersedia) → diajukan → ditransfer admin.
 * Pendapatan = ongkir kotor − potongan platform (LOKALOKA_COURIER_COMMISSION, default 5%).
 */
class CourierPayoutController extends Controller
{
    private function partner(): Partner
    {
        $p = auth()->user()->partner;
        abort_unless($p && $p->type === 'logistics', 403);

        return $p;
    }

    private function orders(Partner $p)
    {
        return Order::where('courier_partner_id', $p->id)->where('courier_fee', '>', 0);
    }

    private function own(CourierPayout $payout): CourierPayout
    {
        abort_unless($payout->partner_id === $this->partner()->id, 404);

        return $payout;
    }

    public function index()
    {
        $p = $this->partner();
        $net = 'COALESCE(SUM(courier_fee - courier_commission), 0)';

        return view('partner.earnings.index', [
            'partner' => $p,
            'rate' => (float) config('lokaloka.courier_commission_percent'),
            'available' => (int) $this->orders($p)->where('status', 'completed')->whereNull('courier_payout_id')->whereNull('refund_status')->selectRaw("$net as v")->value('v'),
            'inProcess' => (int) $this->orders($p)->where('status', 'shipped')->selectRaw("$net as v")->value('v'),
            'withdrawn' => (int) CourierPayout::where('partner_id', $p->id)->where('status', 'paid')->sum('amount'),
            'requested' => (int) CourierPayout::where('partner_id', $p->id)->where('status', 'requested')->sum('amount'),
            'payouts' => CourierPayout::where('partner_id', $p->id)->latest()->paginate(10),
            'ledger' => $this->orders($p)->whereIn('status', ['shipped', 'completed'])->with('courierPayout')->latest('shipped_at')->take(30)->get(),
            'min' => (int) config('lokaloka.payout_min'),
        ]);
    }

    public function show(CourierPayout $payout)
    {
        $this->own($payout);

        return view('partner.earnings.show', ['payout' => $payout->load('orders')]);
    }

    public function bank(Request $request)
    {
        $p = $this->partner();
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account' => ['required', 'string', 'regex:/^[0-9]{5,25}$/'],
            'bank_holder' => ['required', 'string', 'max:100'],
        ]);
        $p->update($data);

        return back()->with('success', 'Rekening pencairan disimpan.');
    }

    public function store(Request $request)
    {
        $p = $this->partner();
        $pick = $request->input('mode') === 'selected';
        $ids = collect((array) $request->input('orders', []))->filter(fn ($v) => ctype_digit((string) $v))->map(fn ($v) => (int) $v)->values();
        if ($pick && $ids->isEmpty()) {
            return back()->with('error', 'Centang dulu pesanan yang ingin dicairkan pada tabel "Rincian pendapatan per paket".');
        }
        if (! $p->hasBankInfo()) {
            return back()->with('error', 'Lengkapi rekening pencairan terlebih dahulu.');
        }
        if (CourierPayout::where('partner_id', $p->id)->where('status', 'requested')->count() >= 3) {
            return back()->with('error', 'Masih ada 3 pengajuan yang menunggu transfer. Tunggu diproses admin atau batalkan salah satunya.');
        }

        $payout = DB::transaction(function () use ($p, $pick, $ids) {
            $orders = $this->orders($p)->where('status', 'completed')->whereNull('courier_payout_id')->whereNull('refund_status')
                ->when($pick, fn ($q) => $q->whereIn('id', $ids))->lockForUpdate()->get();
            $amount = (int) $orders->sum(fn ($o) => $o->courier_net);

            if ($amount < (int) config('lokaloka.payout_min')) {
                return null;
            }

            $payout = CourierPayout::create([
                'code' => CourierPayout::newCode(),
                'partner_id' => $p->id, 'amount' => $amount,
                'bank_name' => $p->bank_name, 'bank_account' => $p->bank_account, 'bank_holder' => $p->bank_holder,
            ]);
            Order::whereIn('id', $orders->pluck('id'))->update(['courier_payout_id' => $payout->id]);

            return $payout;
        });

        if (! $payout) {
            return back()->with('error', 'Saldo belum mencapai minimal pencairan Rp '.number_format((int) config('lokaloka.payout_min'), 0, ',', '.').'.');
        }

        Notifier::toAdmins('Pengajuan pencairan kurir '.$payout->code, $p->business_name.' mengajukan pencairan Rp '.number_format($payout->amount, 0, ',', '.').'.', route('admin.courier-payouts.index', [], false), 'payout');

        return redirect()->route('partner.earnings.show', $payout->id)->with('success', 'Pencairan diajukan. Dana ditransfer admin ke rekening Anda.');
    }

    public function cancel(CourierPayout $payout)
    {
        $this->own($payout);

        $done = DB::transaction(function () use ($payout) {
            $c = CourierPayout::whereKey($payout->id)->lockForUpdate()->first();
            if ($c->status !== 'requested') {
                return false;
            }
            $c->update(['status' => 'cancelled', 'processed_at' => now(), 'admin_note' => 'Dibatalkan oleh mitra.']);
            Order::where('courier_payout_id', $c->id)->update(['courier_payout_id' => null]);

            return true;
        });

        return $done
            ? redirect()->route('partner.earnings.index')->with('success', 'Pengajuan dibatalkan. Saldo kembali tersedia.')
            : back()->with('error', 'Pengajuan ini sudah diproses admin dan tidak bisa dibatalkan.');
    }
}
