@extends('layouts.app')
@section('title', 'Kebijakan Privasi')

@section('content')
{{-- CATATAN PEMILIK: ini templat awal, bukan nasihat hukum. Tinjau dengan penasihat hukum (termasuk kepatuhan UU Pelindungan Data Pribadi) sebelum dipublikasikan. --}}
<div class="container legal">
    <x-back :href="route('home')" label="Beranda" />
    <h1>Kebijakan Privasi</h1>
    <p class="muted">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>

    <h2>Data yang kami kumpulkan</h2>
    <ul>
        <li>Data akun: nama, email, nomor telepon, kota, foto profil.</li>
        <li>Data transaksi: alamat pengiriman, pesanan, bukti pembayaran, ulasan.</li>
        <li>Data mitra: nama usaha, alamat, kontak, rekening toko.</li>
        <li>Data layanan pelanggan: isi chat dengan toko/kurir, tiket bantuan, dan akun Google (hanya email, nama, dan ID akun) bila Anda memakai verifikasi Google.</li>
    </ul>

    <h2>Cara kami menggunakan data</h2>
    <ul>
        <li>Memproses pesanan dan pengiriman, termasuk membagikan nama, telepon, dan alamat penerima kepada penjual terkait.</li>
        <li>Memproses pembayaran online melalui penyedia pembayaran pihak ketiga (nama, email, telepon, dan nilai transaksi dibagikan kepada mereka untuk keperluan pembayaran).</li>
        <li>Memperkirakan ongkos kirim dari kota asal dan tujuan (nama kota dapat dikirim ke layanan peta OpenStreetMap untuk dicari koordinatnya).</li>
        <li>Menjaga keamanan akun: kami mencatat waktu, alamat IP, dan jenis perangkat/peramban pada aktivitas masuk, serta mengirim peringatan bila ada masuk dari perangkat baru.</li>
        <li>Mengirim notifikasi terkait pesanan dan akun.</li>
        <li>Menjaga keamanan, mencegah penipuan, dan meningkatkan layanan.</li>
    </ul>

    <h2>Penyimpanan dan keamanan</h2>
    <p>Kata sandi disimpan dalam bentuk ter-hash. Bukti pembayaran disimpan privat dan hanya dapat dilihat pembeli, penjual terkait, dan admin. Kami tidak menjual data pribadi Anda. Admin Lokaloka dapat melihat data akun, pesanan, dan percakapan terkait kendala untuk keperluan layanan pelanggan dan penyelesaian sengketa; setiap akses ke data pribadi dicatat dalam log audit.</p>

    <h2>Hak Anda</h2>
    <p>Anda dapat memperbarui data akun kapan saja melalui halaman akun, dan meminta penghapusan data dengan menghubungi kami.</p>

    <h2>Kontak</h2>
    <p><a href="mailto:{{ config('lokaloka.contact_email') }}" style="color:var(--primary)">{{ config('lokaloka.contact_email') }}</a></p>
</div>
@endsection
