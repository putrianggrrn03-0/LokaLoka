<section class="panel" style="margin-top:1.2rem">
    <h3 style="margin-top:0">Ringkasan lengkap</h3>
    <p class="muted small" style="margin:0 0 .9rem">{{ $full['from']->translatedFormat('l, d M Y H:i') }} → {{ $full['to']->translatedFormat('l, d M Y H:i') }}</p>
    <div class="pd-cards">
        <div class="pd-card"><small>Nilai transaksi (selesai)</small><strong>@rp($full['gmv'])</strong><span class="small">{{ $full['orders'] }} pesanan · rata-rata @rp($full['avg'])</span></div>
        <div class="pd-card"><small>Komisi platform</small><strong>@rp($full['commission'])</strong><span class="small">Ongkir @rp($full['shipping']) · diskon @rp($full['discount'])</span></div>
        <div class="pd-card"><small>Pesanan masuk</small><strong>{{ $full['created'] }}</strong><span class="small">{{ $full['cancelled'] }} dibatalkan · {{ $full['items'] }} barang terjual</span></div>
        <div class="pd-card"><small>Pengguna baru</small><strong>{{ $full['newBuyers'] }} pembeli</strong><span class="small">Mitra: {{ $full['newPartners']->sum() }} ({{ $full['newPartners']->map(fn ($c, $t) => (\App\Models\Partner::TYPES[$t] ?? $t).' '.$c)->implode(', ') ?: '-' }})</span></div>
        <div class="pd-card"><small>Paket terkirim</small><strong>{{ $full['shipDelivered'] }}</strong><span class="small">Oleh mitra logistik dan kurir toko</span></div>
        <div class="pd-card"><small>Ulasan platform</small><strong>{{ $full['reviewCount'] ? number_format($full['reviewAvg'], 1, ',', '') : '-' }}</strong><span class="small">{{ $full['reviewCount'] }} ulasan baru</span></div>
    </div>

    <div class="pr-top" style="grid-template-columns:1fr 1fr">
        <div>
            <h4>Metode pembayaran</h4>
            <div class="table-wrap"><table><thead><tr><th>Metode</th><th>Pesanan</th><th>Nilai</th></tr></thead><tbody>
            @forelse($full['byMethod'] as $m)
                <tr><td>{{ ['gateway' => 'Pembayaran online', 'bank_transfer' => 'Transfer manual', 'cod' => 'COD'][$m->payment_method] ?? $m->payment_method }}</td><td>{{ $m->c }}</td><td>@rp((int) $m->t)</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody></table></div>
            <h4>Pesanan menurut status</h4>
            <div class="table-wrap"><table><tbody>
            @forelse($full['byStatus'] as $st => $c)
                <tr><td>{{ \App\Models\Order::STATUS[$st] ?? $st }}</td><td>{{ $c }}</td></tr>
            @empty
                <tr><td class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody></table></div>
        </div>
        <div>
            <h4>Toko terlaris</h4>
            <div class="table-wrap"><table><thead><tr><th>Toko</th><th>Pesanan</th><th>Nilai</th></tr></thead><tbody>
            @forelse($full['topShops'] as $t)
                <tr><td>{{ $t->shop?->name ?? '-' }}</td><td>{{ $t->orders }}</td><td>@rp((int) $t->revenue)</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody></table></div>
            <h4>Produk terlaris</h4>
            <div class="table-wrap"><table><thead><tr><th>Produk</th><th>Terjual</th><th>Nilai</th></tr></thead><tbody>
            @forelse($full['topProducts'] as $t)
                <tr><td>{{ $t->product_name }}</td><td>{{ $t->qty }}</td><td>@rp((int) $t->revenue)</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody></table></div>
            <h4>Pembeli teratas</h4>
            <div class="table-wrap"><table><thead><tr><th>Pembeli</th><th>Pesanan</th><th>Nilai</th></tr></thead><tbody>
            @forelse($full['topBuyers'] as $t)
                <tr><td>{{ $t->user?->name ?? '-' }}</td><td>{{ $t->orders }}</td><td>@rp((int) $t->revenue)</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody></table></div>
        </div>
    </div>
</section>
