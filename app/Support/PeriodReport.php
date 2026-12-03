<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\PlatformReview;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;

/**
 * Rekap per hari / minggu / bulan / tahun untuk semua jenis mitra dan admin.
 * Setiap jenis punya kolom sendiri (lihat config()).
 */
class PeriodReport
{
    public const MODES = ['hari' => 'Harian', 'minggu' => 'Mingguan', 'bulan' => 'Bulanan', 'tahun' => 'Tahunan'];

    /** Kolom per jenis laporan. money = tampil sebagai Rupiah. */
    public static function config(string $kind, bool $shopScope = false): array
    {
        $c = match ($kind) {
            'supply' => [
                'title' => 'Permintaan penawaran & kesepakatan',
                'cols' => ['created' => ['Permintaan masuk', false], 'accepted' => ['Disepakati', false], 'declined' => ['Ditolak', false], 'value' => ['Nilai kesepakatan', true]],
                'primary' => 'value', 'done' => 'accepted', 'created' => 'created', 'doneLabel' => 'disepakati', 'createdLabel' => 'permintaan masuk', 'moneyLabel' => 'Nilai kesepakatan',
            ],
            'procure', 'institution' => [
                'title' => 'Pengadaan & permintaan penawaran',
                'cols' => ['created' => ['Permintaan dikirim', false], 'accepted' => ['Disepakati', false], 'declined' => ['Ditolak', false], 'value' => ['Nilai pengadaan', true]]
                    + ($kind === 'institution' ? ['programs' => ['Program dibuat', false], 'applicants' => ['Pelamar masuk', false]] : []),
                'primary' => 'value', 'done' => 'accepted', 'created' => 'created', 'doneLabel' => 'disepakati', 'createdLabel' => 'permintaan dikirim', 'moneyLabel' => 'Nilai pengadaan',
            ],
            'logistics' => [
                'title' => 'Paket & pendapatan ongkir',
                'cols' => ['created' => ['Paket diterima', false], 'delivered' => ['Terkirim', false], 'failed' => ['Gagal / retur', false], 'value' => ['Ongkir paket terkirim', true]],
                'primary' => 'value', 'done' => 'delivered', 'created' => 'created', 'doneLabel' => 'terkirim', 'createdLabel' => 'paket diterima', 'moneyLabel' => 'Ongkir terkirim',
            ],
            default => [
                'title' => 'Pesanan & pendapatan',
                'cols' => ['created' => ['Pesanan masuk', false], 'cancelled' => ['Dibatalkan', false], 'done' => ['Selesai', false], 'items' => ['Barang', false], 'revenue' => ['Pendapatan', true], 'commission' => ['Komisi platform', true]]
                    + ($shopScope ? ['net' => ['Diterima toko', true]] : []),
                'primary' => 'revenue', 'done' => 'done', 'created' => 'created', 'doneLabel' => 'selesai', 'createdLabel' => 'pesanan masuk', 'moneyLabel' => 'Pendapatan',
            ],
        };

        return $c;
    }

    /** Jenis laporan untuk seorang mitra. */
    public static function kindFor(Partner $p): string
    {
        return match ($p->type) {
            'supplier' => 'supply',
            'reseller' => 'procure',
            'institution' => 'institution',
            'logistics' => 'logistics',
            default => 'orders',
        };
    }

    public static function key(string $mode, Carbon $d): string
    {
        return match ($mode) {
            'minggu' => $d->copy()->startOfWeek()->format('Y-m-d'),
            'bulan' => $d->format('Y-m'),
            'tahun' => $d->format('Y'),
            default => $d->format('Y-m-d'),
        };
    }

    /** Rentang [awal, akhir] dari kunci periode; null bila tidak valid. */
    public static function range(string $mode, ?string $key): ?array
    {
        if (! $key) {
            return null;
        }
        try {
            $d = match ($mode) {
                'bulan' => Carbon::createFromFormat('!Y-m', $key),
                'tahun' => Carbon::createFromFormat('!Y', $key),
                default => Carbon::createFromFormat('!Y-m-d', $key),
            };
        } catch (\Throwable) {
            return null;
        }
        if (! $d) {
            return null;
        }
        $unit = ['minggu' => 'week', 'bulan' => 'month', 'tahun' => 'year'][$mode] ?? 'day';

        return [$d->copy()->startOf($unit), $d->copy()->endOf($unit)];
    }

    /**
     * Kejadian bernilai: tiap item = [waktu, [kolom => tambahan]].
     * Dipakai untuk kolom tabel maupun kartu ringkasan.
     */
    private static function events(string $kind, ?Partner $p, ?int $shopId, Carbon $since): array
    {
        $ev = [];
        if ($kind === 'orders') {
            $scope = Order::query()->when($shopId, fn ($q) => $q->where('shop_id', $shopId));
            foreach ((clone $scope)->where('created_at', '>=', $since)->get(['id', 'created_at', 'status']) as $o) {
                $ev[] = [$o->created_at, ['created' => 1, 'cancelled' => $o->status === 'cancelled' ? 1 : 0]];
            }
            foreach ((clone $scope)->where('status', 'completed')->where('completed_at', '>=', $since)->withSum('items as items_qty', 'qty')->get() as $o) {
                $ev[] = [$o->completed_at, ['done' => 1, 'revenue' => (int) $o->total, 'commission' => (int) $o->commission_amount, 'net' => $o->seller_net, 'items' => (int) $o->items_qty]];
            }
        } elseif ($kind === 'supply' || $kind === 'procure' || $kind === 'institution') {
            $q = Rfq::query()->where($kind === 'supply' ? 'target_id' : 'requester_id', $p->id)->where('created_at', '>=', $since);
            foreach ($q->get() as $r) {
                $acc = $r->status === 'accepted';
                $ev[] = [$r->created_at, [
                    'created' => 1,
                    'accepted' => $acc ? 1 : 0,
                    'declined' => $r->status === 'declined' ? 1 : 0,
                    'value' => $acc ? (int) $r->quote_price * (int) $r->qty : 0,
                ]];
            }
            if ($kind === 'institution') {
                foreach (Program::where('partner_id', $p->id)->where('created_at', '>=', $since)->get(['id', 'created_at']) as $g) {
                    $ev[] = [$g->created_at, ['programs' => 1]];
                }
                foreach (ProgramApplication::whereIn('program_id', Program::where('partner_id', $p->id)->pluck('id'))->where('created_at', '>=', $since)->get(['id', 'created_at']) as $a) {
                    $ev[] = [$a->created_at, ['applicants' => 1]];
                }
            }
        } elseif ($kind === 'logistics') {
            foreach (Shipment::with('order:id,shipping_cost')->where('courier_partner_id', $p->id)->where('created_at', '>=', $since)->get() as $s) {
                $ok = $s->status === 'delivered';
                $ev[] = [$s->created_at, [
                    'created' => 1,
                    'delivered' => $ok ? 1 : 0,
                    'failed' => in_array($s->status, ['failed', 'returned'], true) ? 1 : 0,
                    'value' => $ok ? (int) ($s->order?->shipping_cost ?? 0) : 0,
                ]];
            }
        }

        return $ev;
    }

    /** Daftar rincian pada satu periode (untuk drill-down). */
    private static function detail(string $kind, ?Partner $p, ?int $shopId, array $r): array
    {
        $out = [];
        if ($kind === 'orders') {
            $q = Order::with('shop')->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
                ->where(fn ($q) => $q->whereBetween('created_at', $r)
                    ->orWhere(fn ($w) => $w->where('status', 'completed')->whereBetween('completed_at', $r)))
                ->latest()->take(100)->get();
            foreach ($q as $o) {
                $out[] = ['at' => $o->created_at, 'code' => $o->code, 'who' => $o->shop?->name ?? '-', 'amount' => (int) $o->total, 'status' => $o->status_label, 'class' => $o->status_class, 'invoice' => $o->code];
            }
        } elseif ($kind === 'logistics') {
            foreach (Shipment::with('order:id,code,shipping_cost')->where('courier_partner_id', $p->id)->whereBetween('created_at', $r)->latest()->take(100)->get() as $s) {
                $out[] = ['at' => $s->created_at, 'code' => $s->tracking_number, 'who' => $s->courier_name, 'amount' => (int) ($s->order?->shipping_cost ?? 0), 'status' => $s->status_label, 'class' => $s->status_class, 'invoice' => null];
            }
        } else {
            $q = Rfq::with(['requester', 'target'])->where($kind === 'supply' ? 'target_id' : 'requester_id', $p->id)->whereBetween('created_at', $r)->latest()->take(100)->get();
            foreach ($q as $x) {
                $other = $kind === 'supply' ? $x->requester : $x->target;
                $out[] = ['at' => $x->created_at, 'code' => $x->item_name.' ('.$x->qty.' '.$x->unit.')', 'who' => $other?->business_name ?? '-', 'amount' => $x->status === 'accepted' ? (int) $x->quote_price * (int) $x->qty : null, 'status' => $x->status_label, 'class' => $x->status_class, 'invoice' => null];
            }
        }

        return $out;
    }

    public static function build(string $mode, string $kind, ?Partner $p = null, ?int $shopId = null, ?string $pick = null): array
    {
        $now = now();
        $cfg = self::config($kind, (bool) $shopId);
        [$count, $from] = match ($mode) {
            'minggu' => [12, $now->copy()->startOfWeek()->subWeeks(11)],
            'bulan' => [12, $now->copy()->startOfMonth()->subMonths(11)],
            'tahun' => [5, $now->copy()->startOfYear()->subYears(4)],
            default => [30, $now->copy()->startOfDay()->subDays(29)],
        };

        $blank = array_fill_keys(array_keys($cfg['cols']), 0);
        $rows = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            $d = match ($mode) {
                'minggu' => $now->copy()->startOfWeek()->subWeeks($i),
                'bulan' => $now->copy()->startOfMonth()->subMonths($i),
                'tahun' => $now->copy()->startOfYear()->subYears($i),
                default => $now->copy()->startOfDay()->subDays($i),
            };
            $label = match ($mode) {
                'minggu' => 'Minggu ke-'.$d->isoWeek().' ('.$d->translatedFormat('d M').' – '.$d->copy()->endOfWeek()->translatedFormat('d M Y').')',
                'bulan' => $d->translatedFormat('F Y'),
                'tahun' => $d->format('Y'),
                default => $d->translatedFormat('l, d M Y'),
            };
            $rows[self::key($mode, $d)] = ['label' => $label] + $blank;
        }

        // Ambil juga data sejak awal tahun untuk kartu "tahun ini".
        $since = $from->copy()->min($now->copy()->startOfYear());
        $events = self::events($kind, $p, $shopId, $since);

        foreach ($events as [$at, $delta]) {
            $k = self::key($mode, $at);
            if (isset($rows[$k])) {
                foreach ($delta as $col => $v) {
                    if (isset($blank[$col])) {
                        $rows[$k][$col] += $v;
                    }
                }
            }
        }

        $sum = function (Carbon $s) use ($events, $cfg) {
            $t = ['money' => 0, 'done' => 0, 'created' => 0];
            foreach ($events as [$at, $delta]) {
                if ($at->lt($s)) {
                    continue;
                }
                $t['money'] += $delta[$cfg['primary']] ?? 0;
                $t['done'] += $delta[$cfg['done']] ?? 0;
                $t['created'] += $delta[$cfg['created']] ?? 0;
            }

            return $t;
        };

        $detail = null;
        $detailRows = [];
        if (($r = self::range($mode, $pick)) && isset($rows[$pick])) {
            $detail = $rows[$pick]['label'];
            $detailRows = self::detail($kind, $p, $shopId, $r);
        }

        $maxRow = max(1, (int) max(array_map(fn ($x) => $x[$cfg['primary']], $rows)));

        return [
            'mode' => $mode,
            'modes' => self::MODES,
            'kind' => $kind,
            'cfg' => $cfg,
            'rows' => array_reverse($rows, true),
            'maxRevenue' => $maxRow,
            'now' => $now,
            'windowFrom' => $from,
            'cards' => [
                ['Hari ini', $now->translatedFormat('l, d M Y'), $sum($now->copy()->startOfDay())],
                ['Minggu ini', $now->copy()->startOfWeek()->translatedFormat('d M').' – '.$now->copy()->endOfWeek()->translatedFormat('d M Y'), $sum($now->copy()->startOfWeek())],
                ['Bulan ini', $now->translatedFormat('F Y'), $sum($now->copy()->startOfMonth())],
                ['Tahun ini', $now->format('Y'), $sum($now->copy()->startOfYear())],
            ],
            'pick' => $detail ? $pick : null,
            'detail' => $detail,
            'detailRows' => $detailRows,
            'recent' => array_slice(self::detail($kind, $p, $shopId, [$now->copy()->subYears(5), $now]), 0, 15),
        ];
    }

    /** CSV rekap periode (kolom mengikuti jenis laporan). */
    public static function csv(array $data): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_merge(['Periode'], array_map(fn ($c) => $c[0], $data['cfg']['cols'])));
        foreach ($data['rows'] as $r) {
            fputcsv($out, array_merge([$r['label']], array_map(fn ($k) => $r[$k], array_keys($data['cfg']['cols']))));
        }
        rewind($out);

        return "\xEF\xBB\xBF".stream_get_contents($out);
    }

    /** Ringkasan lengkap platform untuk admin pada rentang tertentu. */
    public static function platform(Carbon $from, Carbon $to): array
    {
        $done = Order::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->get();
        $ids = $done->pluck('id');
        $gmv = (int) $done->sum('total');
        $created = Order::whereBetween('created_at', [$from, $to]);

        return [
            'from' => $from, 'to' => $to,
            'gmv' => $gmv,
            'orders' => $done->count(),
            'avg' => $done->count() ? (int) round($gmv / $done->count()) : 0,
            'shipping' => (int) $done->sum('shipping_cost'),
            'discount' => (int) $done->sum('discount'),
            'commission' => (int) $done->sum('commission_amount'),
            'created' => (clone $created)->count(),
            'cancelled' => (clone $created)->where('status', 'cancelled')->count(),
            'items' => (int) OrderItem::whereIn('order_id', $ids)->sum('qty'),
            'byMethod' => Order::whereBetween('created_at', [$from, $to])->selectRaw('payment_method, COUNT(*) as c, SUM(total) as t')->groupBy('payment_method')->get(),
            'byStatus' => Order::whereBetween('created_at', [$from, $to])->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'topShops' => Order::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->selectRaw('shop_id, SUM(total) as revenue, COUNT(*) as orders')->groupBy('shop_id')->orderByDesc('revenue')->with('shop')->take(5)->get(),
            'topBuyers' => Order::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->selectRaw('user_id, SUM(total) as revenue, COUNT(*) as orders')->groupBy('user_id')->orderByDesc('revenue')->with('user')->take(5)->get(),
            'topProducts' => OrderItem::whereIn('order_id', $ids)->selectRaw('product_name, SUM(qty) as qty, SUM(subtotal) as revenue')->groupBy('product_name')->orderByDesc('revenue')->take(5)->get(),
            'newBuyers' => User::where('role', 'buyer')->whereBetween('created_at', [$from, $to])->count(),
            'newPartners' => Partner::selectRaw('type, COUNT(*) as c')->whereBetween('created_at', [$from, $to])->groupBy('type')->pluck('c', 'type'),
            'rfqAccepted' => Rfq::where('status', 'accepted')->whereBetween('created_at', [$from, $to])->count(),
            'shipDelivered' => Shipment::where('status', 'delivered')->whereBetween('created_at', [$from, $to])->count(),
            'reviewAvg' => (float) PlatformReview::published()->whereBetween('created_at', [$from, $to])->avg('rating'),
            'reviewCount' => PlatformReview::published()->whereBetween('created_at', [$from, $to])->count(),
        ];
    }
}
