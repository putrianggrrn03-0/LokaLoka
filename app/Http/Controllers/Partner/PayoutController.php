<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Shop;
use App\Services\Notifier;
use Illuminate\Support\Facades\DB;

/**
 * Saldo penjual dari pembayaran online (dana dipegang platform). Pesanan COD/transfer manual tidak masuk saldo
 * karena uangnya langsung diterima penjual.
 *
 * Siklus saldo satu pesanan: dibayar (ditahan) → selesai (tersedia) → diajukan (dalam pencairan) → ditransfer.
 */
class PayoutController extends Controller
{
    private function shop(): Shop
    {
        $shop = auth()->user()->partner?->shop;
        abort_unless($shop, 403);

        return $shop;
    }

    private function gatewayOrders(Shop $shop)
    {
        return Order::where('shop_id', $shop->id)->where('payment_method', 'gateway');
    }

    private function ownPayout(Payout $payout): Payout
    {
        abort_unless($payout->shop_id === $this->shop()->id, 404);

        return $payout;
    }

    public function index()
    {
        $shop = $this->shop();
        $net = "COALESCE(SUM(total - commission_amount + CASE WHEN discount_by = 'platform' THEN discount ELSE 0 END - courier_fee), 0)";

        return view('partner.payouts.index', [
            'shop' => $shop,
            'available' => (int) $this->gatewayOrders($shop)->where('status', 'completed')->whereNull('payout_id')->selectRaw("$net as v")->value('v'),
            'inProcess' => (int) $this->gatewayOrders($shop)->whereIn('status', ['processing', 'shipped'])->selectRaw("$net as v")->value('v'),
            'withdrawn' => (int) Payout::where('shop_id', $shop->id)->where('status', 'paid')->sum('amount'),
            'requested' => (int) Payout::where('shop_id', $shop->id)->where('status', 'requested')->sum('amount'),
            'payouts' => Payout::where('shop_id', $shop->id)->latest()->paginate(10),
            'ledger' => $this->gatewayOrders($shop)->whereIn('status', ['processing', 'shipped', 'completed'])->with('payout')->latest('paid_at')->take(30)->get(),
            'min' => (int) config('lokaloka.payout_min'),
        ]);
    }

    public function show(Payout $payout)
    {
        $this->ownPayout($payout);

        return view('partner.payouts.show', ['payout' => $payout->load('orders')]);
    }

    public function store(\Illuminate\Http\Request $request)
    {
        $shop = $this->shop();
        $pick = $request->input('mode') === 'selected';
        $ids = collect((array) $request->input('orders', []))->filter(fn ($v) => ctype_digit((string) $v))->map(fn ($v) => (int) $v)->values();
        if ($pick && $ids->isEmpty()) {
            return back()->with('error', 'Centang dulu pesanan yang ingin dicairkan pada tabel "Rincian saldo per pesanan".');
        }

        if (! $shop->hasBankInfo()) {
            return back()->with('error', 'Lengkapi rekening bank toko terlebih dahulu di menu Profil toko.');
        }
        if (Payout::where('shop_id', $shop->id)->where('status', 'requested')->count() >= 3) {
            return back()->with('error', 'Masih ada 3 pengajuan yang menunggu transfer. Tunggu diproses admin atau batalkan salah satunya.');
        }

        $payout = DB::transaction(function () use ($shop, $pick, $ids) {
            $orders = $this->gatewayOrders($shop)->where('status', 'completed')->whereNull('payout_id')->whereNull('refund_status')
                ->when($pick, fn ($q) => $q->whereIn('id', $ids))->lockForUpdate()->get();
            $amount = (int) $orders->sum(fn ($o) => $o->seller_net);

            if ($amount < (int) config('lokaloka.payout_min')) {
                return null;
            }

            $payout = Payout::create([
                'code' => Payout::newCode(),
                'shop_id' => $shop->id, 'amount' => $amount,
                'bank_name' => $shop->bank_name, 'bank_account' => $shop->bank_account, 'bank_holder' => $shop->bank_holder,
            ]);
            Order::whereIn('id', $orders->pluck('id'))->update(['payout_id' => $payout->id]);

            return $payout;
        });

        if (! $payout) {
            return back()->with('error', 'Saldo belum mencapai minimal pencairan Rp '.number_format((int) config('lokaloka.payout_min'), 0, ',', '.').'.');
        }

        Notifier::toAdmins('Pengajuan pencairan dana '.$payout->code, $shop->name.' mengajukan pencairan Rp '.number_format($payout->amount, 0, ',', '.').'.', route('admin.payouts.index', [], false), 'payout');

        return redirect()->route('partner.payouts.show', $payout->id)->with('success', 'Pencairan diajukan. Dana ditransfer admin ke rekening toko Anda.');
    }

    /** Penjual boleh membatalkan pengajuan selama belum ditransfer; saldo kembali tersedia. */
    public function cancel(Payout $payout)
    {
        $this->ownPayout($payout);

        $done = DB::transaction(function () use ($payout) {
            $p = Payout::whereKey($payout->id)->lockForUpdate()->first();
            if ($p->status !== 'requested') {
                return false;
            }
            $p->update(['status' => 'cancelled', 'processed_at' => now(), 'admin_note' => 'Dibatalkan oleh penjual.']);
            Order::where('payout_id', $p->id)->update(['payout_id' => null]);

            return true;
        });

        return $done
            ? redirect()->route('partner.payouts.index')->with('success', 'Pengajuan dibatalkan. Saldo kembali tersedia.')
            : back()->with('error', 'Pengajuan ini sudah diproses admin dan tidak bisa dibatalkan.');
    }
}
