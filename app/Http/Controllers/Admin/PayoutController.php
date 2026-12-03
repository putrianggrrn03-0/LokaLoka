<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Payout;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'requested');

        $query = Payout::with(['shop.partner', 'orders'])->latest();
        if (isset(Payout::STATUS[$status])) {
            $query->where('status', $status);
        }

        return view('admin.payouts.index', [
            'payouts' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => Payout::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    /** Ekspor pengajuan yang menunggu transfer ke CSV (untuk transfer massal di internet banking). */
    public function export()
    {
        $rows = Payout::with('shop')->where('status', 'requested')->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Kode', 'Toko', 'Bank', 'No. rekening', 'Atas nama', 'Jumlah', 'Diajukan']);
            foreach ($rows as $p) {
                // Awali dengan apostrof bila sel diawali karakter rumus (cegah CSV injection).
                $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
                fputcsv($out, [$p->code, $safe($p->shop->name), $safe($p->bank_name), "'".$p->bank_account, $safe($p->bank_holder), $p->amount, $p->created_at->format('Y-m-d H:i')]);
            }
            fclose($out);
        }, 'pencairan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Dana sudah ditransfer admin ke rekening toko (di luar sistem). */
    public function pay(Request $request, Payout $payout)
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:120'], 'admin_note' => ['nullable', 'string', 'max:300']]);
        if ($payout->status !== 'requested') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $payout->update(['status' => 'paid', 'processed_at' => now(), 'reference' => $data['reference'], 'admin_note' => $data['admin_note'] ?? null]);
        AdminLog::record('payout.paid', "Menandai pencairan Rp ".number_format($payout->amount, 0, ',', '.')." ke toko {$payout->shop->name} sudah ditransfer", 'payout', $payout->id);
        Notifier::to($payout->shop->partner->user, 'Pencairan dana ditransfer', 'Rp '.number_format($payout->amount, 0, ',', '.').' sudah ditransfer ke rekening toko Anda (ref. '.$payout->reference.').', route('partner.payouts.index', [], false), 'payout');

        return back()->with('success', 'Pencairan ditandai sudah ditransfer.');
    }

    public function reject(Request $request, Payout $payout)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:300']]);
        if ($payout->status !== 'requested') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        DB::transaction(function () use ($payout, $data) {
            $payout->update(['status' => 'rejected', 'processed_at' => now(), 'admin_note' => $data['admin_note']]);
            Order::where('payout_id', $payout->id)->update(['payout_id' => null]); // saldo kembali tersedia
        });

        AdminLog::record('payout.rejected', "Menolak pencairan toko {$payout->shop->name}: {$data['admin_note']}", 'payout', $payout->id);
        Notifier::to($payout->shop->partner->user, 'Pencairan dana ditolak', $data['admin_note'].' Saldo dikembalikan dan bisa diajukan lagi.', route('partner.payouts.index', [], false), 'payout');

        return back()->with('success', 'Pengajuan ditolak dan saldo dikembalikan.');
    }
}
