@extends('layouts.app')
@section('title', 'Syarat & Ketentuan')

@section('content')
{{-- CATATAN PEMILIK: ini templat awal, bukan nasihat hukum. Tinjau dengan penasihat hukum dan sesuaikan badan usaha, alamat, dan tarif sebelum dipublikasikan. --}}
<div class="container legal">
    <x-back :href="route('home')" label="Beranda" />
    <h1>Syarat &amp; Ketentuan</h1>
    <p class="muted">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>

    <h2>1. Tentang Lokaloka</h2>
    <p>Lokaloka adalah platform yang mempertemukan pembeli dengan UMKM dan produsen lokal, serta mitra pendukung (mitra penjual dan mitra logistik). Lokaloka berperan sebagai perantara; jual beli terjadi antara pembeli dan penjual.</p>

    <h2>2. Akun</h2>
    <ul>
        <li>Anda bertanggung jawab atas keamanan akun dan kata sandi Anda.</li>
        <li>Jangan membagikan kata sandi, kode OTP, atau kode pemulihan kepada siapa pun, termasuk yang mengaku dari Lokaloka. Kami tidak pernah memintanya.</li>
        <li>Dilarang menaruh tautan, alamat situs, atau kontak pribadi pada deskripsi, ulasan, dan pesan untuk mengajak transaksi di luar Lokaloka atau menyesatkan pengguna (phishing). Pelanggaran dapat berujung penangguhan akun.</li>
        <li>Data yang diberikan harus benar. Akun yang melanggar ketentuan dapat dinonaktifkan atau ditangguhkan.</li>
    </ul>

    <h2>3. Pembelian dan pembayaran</h2>
    <ul>
        <li>Metode pembayaran: (a) bayar online (virtual account, e-wallet, QRIS) melalui penyedia pembayaran pihak ketiga, (b) transfer bank manual ke rekening toko, atau (c) bayar di tempat (COD) bila toko menyediakannya.</li>
        <li>Pada pembayaran online, dana diterima terlebih dahulu oleh platform dan diteruskan kepada penjual setelah pesanan selesai, dikurangi komisi. Bila pesanan dibatalkan setelah dibayar, dana dikembalikan kepada pembeli.</li>
        <li>Kode pembayaran online berlaku terbatas ({{ (int) config('lokaloka.payment.window_minutes') }} menit); pembeli dapat meminta kode baru selama pesanan belum kedaluwarsa.</li>
        <li>Ongkos kirim dihitung otomatis berdasarkan perkiraan jarak antara kota toko dan kota tujuan, dan dapat berbeda dari tarif kurir sebenarnya.</li>
        <li>Pesanan berstatus dikirim yang tidak dikonfirmasi pembeli dalam {{ (int) config('lokaloka.auto_complete_days') }} hari dianggap selesai secara otomatis.</li>
        <li>Pesanan yang belum dibayar dalam {{ (int) config('lokaloka.order_expiry_hours') }} jam dibatalkan otomatis dan stok dikembalikan.</li>
        <li>Pesanan dianggap selesai ketika pembeli menekan "Pesanan diterima".</li>
    </ul>

    <h2>4. Ketentuan penjual dan mitra</h2>
    <ul>
        <li>Mitra wajib memberikan informasi usaha yang benar dan menjual produk yang sah dan sesuai deskripsi.</li>
        <li>Lokaloka berhak menolak, menangguhkan, atau menyembunyikan mitra dan produk yang melanggar ketentuan.</li>
        <li>Penjual dapat mencairkan saldo dari pembayaran online setelah pesanan selesai, dengan minimal pencairan Rp {{ number_format((int) config('lokaloka.payout_min'), 0, ',', '.') }}.</li>
        <li>Platform dapat memungut komisi sebesar {{ rtrim(rtrim(number_format((float) config('lokaloka.commission_percent'), 2), '0'), '.') }}% dari harga produk pada pesanan yang selesai (tanpa ongkir), yang ditagihkan kepada penjual.</li>
        <li>Kesepakatan melalui fitur permintaan penawaran (RFQ) dilakukan langsung antar pihak di luar sistem.</li>
    </ul>

    <h2>5. Ulasan</h2>
    <p>Ulasan harus jujur dan sopan. Ulasan yang mengandung spam, kata kasar, atau pelanggaran lain dapat dihapus.</p>

    <h2>6. Batasan tanggung jawab</h2>
    <p>Lokaloka berusaha menjaga layanan tetap tersedia dan akurat, namun tidak menjamin layanan bebas gangguan. Sengketa antara pembeli dan penjual diupayakan selesai secara musyawarah dengan bantuan admin.</p>

    <h2>7. Kontak</h2>
    <p>Pertanyaan: <a href="mailto:{{ config('lokaloka.contact_email') }}" style="color:var(--primary)">{{ config('lokaloka.contact_email') }}</a></p>
</div>
@endsection
