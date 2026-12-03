<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Faktur {{ $order->code }}</title>
<style>
    *{box-sizing:border-box} body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1f2937;margin:0;background:#f3f4f6}
    .sheet{max-width:820px;margin:1.5rem auto;background:#fff;padding:2.2rem;border:1px solid #e5e7eb;border-radius:10px}
    h1{margin:0;font-size:1.6rem} .muted{color:#6b7280} .small{font-size:.85rem}
    .head{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;border-bottom:2px solid #111827;padding-bottom:1rem;margin-bottom:1.2rem}
    .cols{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.4rem}
    table{width:100%;border-collapse:collapse;margin-bottom:1rem} th,td{padding:.6rem .5rem;border-bottom:1px solid #e5e7eb;text-align:left;font-size:.92rem}
    th{background:#f9fafb;font-size:.8rem;text-transform:uppercase;letter-spacing:.04em} td.r,th.r{text-align:right}
    .tot{margin-left:auto;width:min(340px,100%)} .tot div{display:flex;justify-content:space-between;padding:.3rem 0}
    .tot .g{font-weight:800;font-size:1.1rem;border-top:2px solid #111827;margin-top:.3rem;padding-top:.6rem}
    .bar{max-width:820px;margin:1rem auto 0;display:flex;gap:.6rem;justify-content:flex-end;padding:0 1rem}
    button,a.b{font:inherit;padding:.5rem 1rem;border-radius:8px;border:1px solid #111827;background:#111827;color:#fff;cursor:pointer;text-decoration:none}
    @media print{body{background:#fff}.sheet{border:0;margin:0;padding:0}.bar{display:none}}
    @media (max-width:600px){.cols{grid-template-columns:1fr}.sheet{padding:1.2rem}}
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Cetak / simpan PDF</button></div>
<div class="sheet">
    <div class="head">
        <div><h1>FAKTUR</h1><div class="muted">{{ config('app.name', 'Lokaloka') }}</div></div>
        <div style="text-align:right"><b>{{ $order->code }}</b><br><span class="muted small">Tanggal {{ $order->created_at->translatedFormat('d F Y, H:i') }}</span><br>
            <span class="small">Status: <b>{{ $order->status_label }}</b></span></div>
    </div>

    <div class="cols">
        <div>
            <div class="muted small">Dijual oleh</div>
            <b>{{ $order->shop->name }}</b><br><span class="small">{{ $order->shop->city }}</span>
        </div>
        <div>
            <div class="muted small">Dikirim ke</div>
            <b>{{ $order->recipient_name }}</b><br>
            <span class="small">{{ $order->recipient_phone }}<br>{{ $order->ship_address }}, {{ $order->ship_city }}, {{ $order->ship_province }} {{ $order->ship_postal }}</span>
        </div>
    </div>

    <table>
        <thead><tr><th>Produk</th><th class="r">Harga</th><th class="r">Jml</th><th class="r">Subtotal</th></tr></thead>
        <tbody>
        @foreach($order->items as $it)
            <tr>
                <td>{{ $it->product_name }}@if($it->variant_name)<div class="muted small">Varian: {{ $it->variant_name }}</div>@endif</td>
                <td class="r">@rp($it->unit_price)</td><td class="r">{{ $it->qty }}</td><td class="r">@rp($it->subtotal)</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="tot">
        <div><span class="muted">Subtotal</span><span>@rp($order->subtotal)</span></div>
        <div><span class="muted">Ongkos kirim</span><span>@rp($order->shipping_cost)</span></div>
        @if($order->discount > 0)<div><span class="muted">Potongan{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span><span>− @rp($order->discount)</span></div>@endif
        <div class="g"><span>Total</span><span>@rp($order->total)</span></div>
    </div>

    <div class="cols" style="margin-top:1.4rem">
        <div class="small"><span class="muted">Metode pembayaran</span><br><b>{{ $order->method_label }}</b><br>
            <span class="muted">Tanggal bayar:</span> {{ $order->paid_at?->translatedFormat('d M Y, H:i') ?: 'Belum dibayar' }}</div>
        <div class="small"><span class="muted">Pengiriman</span><br>
            <b>{{ $order->shipment?->courier_name ?? $order->courier ?: '-' }}</b><br>
            <span class="muted">No. resi:</span> {{ $order->shipment?->tracking_number ?? $order->tracking_number ?: '-' }}</div>
    </div>
    <p class="muted small" style="margin-top:1.6rem">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
</div>
</body>
</html>
