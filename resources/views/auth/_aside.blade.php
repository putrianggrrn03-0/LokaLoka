@php $partner = ($variant ?? 'buyer') === 'partner'; @endphp
<aside class="auth-aside">
    @if($partner)
        <span class="eyebrow" style="color:#5EEAD4">Pusat Mitra Lokaloka</span>
        <h2>Bawa produk lokal Anda ke lebih banyak pembeli.</h2>
        <p>Buka toko digital, kelola pesanan dan stok, serta pantau penjualan dari satu dashboard.</p>
        <ul>
            <li><x-icon name="check" :size="18" /> Toko dengan logo, banner, dan cerita usaha Anda</li>
            <li><x-icon name="check" :size="18" /> Pesanan masuk, konfirmasi pembayaran, dan pengiriman</li>
            <li><x-icon name="check" :size="18" /> Laporan penjualan dan ulasan pembeli</li>
            <li><x-icon name="check" :size="18" /> Verifikasi oleh tim Lokaloka</li>
        </ul>
    @else
        <span class="eyebrow" style="color:#5EEAD4">Lokaloka</span>
        <h2>Setiap produk lokal punya cerita.</h2>
        <p>Temukan produk UMKM dan pengrajin pilihan dari Sumatera Utara.</p>
        <ul>
            <li><x-icon name="check" :size="18" /> Produk dari penjual terverifikasi</li>
            <li><x-icon name="check" :size="18" /> Simpan favorit di wishlist</li>
            <li><x-icon name="check" :size="18" /> Pantau pesanan dari bayar sampai tiba</li>
            <li><x-icon name="check" :size="18" /> Harga grosir untuk pembelian jumlah besar</li>
        </ul>
    @endif
</aside>
