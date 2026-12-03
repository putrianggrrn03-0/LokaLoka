# Lokaloka — Tahap 8: Simulator Bayar Online, Pencairan Dana, Perbaikan Chat (di atas Tahap 7)

> **Every Local Product Has a Story.**
> Marketplace UMKM lokal & ekosistem kemitraan digital. Laravel 12.

## Yang baru di Tahap 8

- **Pembayaran online bisa diuji tanpa akun Midtrans (simulator)**: set `LOKALOKA_PAYMENT_SIMULATOR=true` di `.env` (kunci Midtrans kosong, `APP_ENV` bukan production). Di checkout muncul "Bayar online"; pembeli memilih QRIS / Virtual Account / e-wallet di halaman simulasi, menekan "bayar berhasil", dan pesanan otomatis berstatus dibayar lewat jalur yang sama dengan notifikasi Midtrans asli. Simulator **tidak pernah aktif di production** dan mati otomatis begitu `MIDTRANS_SERVER_KEY` diisi.
- **Pembayaran sungguhan**: isi `MIDTRANS_SERVER_KEY`/`MIDTRANS_CLIENT_KEY` (lihat Tahap 5) dan daftarkan URL notifikasi. Halaman Status integrasi menampilkan mode yang aktif.
- **Pencairan dana penjual**: rincian saldo per pesanan (ditahan → tersedia → dalam pencairan → dicairkan), kode pencairan `PO-…`, halaman detail pencairan, penjual dapat membatalkan pengajuan sebelum ditransfer, maksimal 3 pengajuan menunggu. Admin: rincian pesanan per pengajuan, **nomor referensi transfer wajib**, ekspor CSV pengajuan, penolakan mengembalikan saldo.
- **Perbaikan chat**: satu klik tidak lagi terkirim berkali-kali (skrip dimuat sekali, tombol terkunci saat mengirim, server menolak pesan identik dalam 3 detik).
- **Kirim email uji** dari halaman Status integrasi (cek SMTP dengan sekali klik).

**Upgrade dari Tahap 7:** salin `app, bootstrap, config, routes, resources, lang, database, public/css`, tambahkan `LOKALOKA_PAYMENT_SIMULATOR=true` (uji lokal) ke `.env`, lalu `php artisan optimize:clear` dan `php artisan migrate`.

### Alur uji lengkap (tanpa uang sungguhan)
1. Pembeli checkout → "Bayar online" → pilih QRIS/VA/e-wallet → "Simulasikan: bayar berhasil" → pesanan jadi *Diproses*.
2. Penjual mengirim pesanan; pembeli menekan "Pesanan diterima" → pesanan *Selesai*.
3. Penjual: menu *Saldo & pencairan* → saldo tersedia → "Cairkan".
4. Admin: *Pencairan dana* → transfer manual ke rekening toko → isi nomor referensi → "Sudah ditransfer".

### Pencairan otomatis (belum ada)
Transfer ke rekening penjual masih manual oleh admin. Pencairan otomatis memerlukan Midtrans Iris (atau penyedia payout lain) dengan akun bisnis Anda sendiri; itu rencana pengembangan berikutnya.

## Yang baru di Tahap 7

- **Verifikasi Google**: daftar akun (pembeli & mitra) dan lupa kata sandi wajib/dapat lewat akun Google. Aktif otomatis bila `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` diisi di `.env` (tanpa kunci, alur lama tetap jalan). Atur `LOKALOKA_GOOGLE_REQUIRED=false` bila pendaftaran tidak ingin diwajibkan lewat Google.
- **Pengiriman & resi**: penjual memilih kurir mitra Lokaloka (resi otomatis `LKX…`) atau kurir manual (resi diisi sendiri). Kurir punya dashboard "Paket saya", memperbarui status; pembeli melihat riwayat pelacakan.
- **Chat**: pembeli ↔ toko, dan pembeli ↔ kurir mitra yang membawa paketnya (tombol di halaman pesanan, toko, produk; ikon chat di header).
- **Layanan pelanggan (admin)**: tiket bantuan dari pembeli/mitra/kurir dengan 3 kanal (pelapor, pihak terkait, catatan internal), teruskan keluhan, tugaskan, selesaikan/buka lagi; pantau chat.
- **Data lengkap pengguna (admin)**: profil 360° (identitas, alamat, pesanan, tiket, catatan internal). Perlu konfirmasi kata sandi dan setiap akses dicatat di log audit (`pii.view`).
- **Detail pesanan pembeli**: tanggal beli/bayar, subtotal, ongkir, potongan kupon, total, resi, status pelacakan, faktur cetak (`/faktur/{kode}`).
- **Kupon**: persen / nominal / gratis ongkir. Kupon platform (admin, ditanggung Lokaloka) dan kupon toko (penjual, ditanggung toko). Kuota, batas per pembeli, masa berlaku, minimal belanja. Kupon kembali saat pesanan dibatalkan.
- **Varian produk**: tiap varian punya harga & stok sendiri (ukuran/rasa/warna). Stok & harga "mulai dari" produk mengikuti varian aktif.

### Menyiapkan Google (lakukan sendiri)
1. Buka Google Cloud Console → buat project → *APIs & Services → OAuth consent screen* (External, isi nama aplikasi & email, tambahkan akun uji bila masih mode Testing).
2. *Credentials → Create credentials → OAuth client ID → Web application*. Tambahkan *Authorized redirect URI*: `{APP_URL}/google/callback` (mis. `http://127.0.0.1:8000/google/callback`; harus persis sama dengan `APP_URL`).
3. Salin Client ID & Secret ke `.env`, lalu `php artisan optimize:clear`.

### Belum ada di Tahap 7 (butuh akun/API Anda atau Tahap 8)
Tarif kurir riil (Biteship/RajaOngkir), notifikasi WhatsApp, captcha Turnstile, QR untuk 2FA, galeri foto produk, filter pencarian lanjutan, analitik penjual, verifikasi KYC.


## Yang baru di Tahap 2

### Sisi pembeli (tampilan marketplace, tanpa istilah "mitra")
| Fitur | Keterangan |
|---|---|
| Etalase | Header dengan pencarian + pilihan kategori, ikon wishlist & keranjang (ada jumlahnya), menu akun, strip kategori |
| Katalog | Cari, filter kategori/kota/grosir, urutkan harga, rating di kartu produk |
| Detail produk | Rating & ulasan, jumlah terjual, harga grosir, stepper jumlah, **Tambah ke keranjang**, **Beli sekarang**, wishlist |
| Keranjang | Dikelompokkan per toko, ubah jumlah, hapus, harga grosir otomatis saat jumlah mencapai minimum |
| Checkout | Pilih alamat, catatan penjual, satu pesanan per toko, stok dikunci agar tidak oversell |
| Pesanan | Daftar dengan tab status, detail + garis waktu, bayar via transfer + unggah bukti, batalkan (sebelum dibayar), konfirmasi terima |
| Ulasan | Beri rating 1–5 + komentar setelah pesanan selesai, halaman "Ulasan saya" |
| Wishlist | Simpan/hapus dari kartu produk atau detail produk |
| Akun | Ringkasan, edit profil + **foto profil**, ganti kata sandi, **buku alamat** (banyak alamat, alamat utama) |
| Tombol kembali | Panah "Kembali" di semua halaman dalam |

### Sisi mitra (dashboard terpisah dari etalase)
| Menu | Keterangan |
|---|---|
| Dashboard | Tugas hari ini (perlu konfirmasi, siap kirim), pendapatan bulan ini, rating, stok menipis, kelengkapan toko |
| Pesanan | Tab status, detail, **konfirmasi/tolak bukti bayar**, **input kurir + resi**, batalkan (stok kembali) |
| Produk saya / Tambah produk | CRUD produk, foto, stok, harga grosir |
| Ulasan pembeli | Semua ulasan untuk produk toko |
| Laporan penjualan | Periode 7/30/90 hari/semua, pendapatan, grafik harian, produk terlaris |
| **Profil toko** | Edit nama, tagline, deskripsi, alamat, **logo**, **banner**, **rekening bank**, ongkir |
| **Akun saya** | Edit profil + **foto profil**, data usaha, ganti kata sandi |

Pendaftaran mitra ada di halaman terpisah: `/mitra/daftar`. Pembeli mendaftar di `/daftar`.

## Yang baru di Tahap 6

**Keranjang:** tombol **− / +** di setiap produk (juga bisa ketik angka). Memperbarui tanpa memuat ulang halaman, dan tetap jalan tanpa JavaScript. Tombol dikunci di jumlah 1 dan di batas stok; sisa stok tampil bila ≤ 10.

**Perlindungan akun**
- **Kunci setelah salah sandi:** 5 kali salah (per email + IP) mengunci 15 menit. Respons waktu sama untuk email terdaftar maupun tidak.
- **Verifikasi 2 langkah (TOTP)** untuk semua peran, di *Keamanan akun*. Mendukung Google Authenticator/Authy/Microsoft Authenticator + 8 kode pemulihan sekali pakai. Inilah pertahanan terkuat terhadap phishing: kata sandi yang dicuri tidak cukup untuk masuk. Wajibkan per peran lewat `LOKALOKA_REQUIRE_2FA=admin` (atau `admin,seller`).
- **Kata sandi lebih kuat:** min. 8, huruf + angka, menolak kata sandi umum. Ganti/atur ulang kata sandi otomatis **mengeluarkan semua perangkat lain**. Tersedia juga tombol "Keluarkan semua perangkat lain".
- **Peringatan masuk dari perangkat baru** (notifikasi + email bila diaktifkan) dan **riwayat keamanan** per akun.
- **Verifikasi email** (tautan bertanda tangan, berlaku 24 jam). Bisa diwajibkan sebelum checkout/pencairan: `LOKALOKA_REQUIRE_VERIFIED_EMAIL=true`.
- **Konfirmasi ulang kata sandi** untuk aksi uang/akun admin: transfer pencairan, tolak pencairan, tandai refund, reset kata sandi pembeli, reset 2FA.

**Anti-phishing**
- **Kode anti-phishing pribadi** di setiap email resmi (reset sandi, verifikasi, notifikasi). Email tanpa kode = palsu.
- Semua tautan di email memakai `APP_URL` (bukan header Host), sehingga email resmi tidak bisa disisipi domain palsu.
- **Teks buatan pengguna tidak boleh memuat tautan/URL/email** (deskripsi produk dan toko, ulasan, catatan, pesan RFQ, alasan pembatalan, dll.), termasuk upaya menyamarkan seperti "titik com". Ini menutup jalur penipuan dan transaksi di luar platform.
- Halaman *Keamanan akun* memuat panduan mengenali penipuan, termasuk domain resmi dan domain pembayaran yang sah.

**Perlindungan aplikasi:** header keamanan (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS di HTTPS), halaman login tidak disimpan cache, perangkap bot (honeypot) pada form login/daftar/lupa sandi, pembatasan laju (rate limit) pada keranjang, checkout, pembayaran, unggah bukti, pencairan, dan ganti sandi, serta pencatatan webhook palsu.

**Admin:** *Log keamanan* (gagal masuk, penguncian, perubahan 2FA/sandi, webhook palsu; dengan pencarian email/IP) dan tombol **Reset 2FA** di detail pembeli/mitra untuk pengguna yang kehilangan ponsel. *Status integrasi* kini juga memeriksa HTTPS, cookie aman, 2FA admin, dan verifikasi email.

### Checklist produksi (wajib dilakukan pemilik)
1. Pasang **HTTPS** (sertifikat gratis Let's Encrypt/Cloudflare). Di `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, `SESSION_SECURE_COOKIE=true`.
2. Hanya izinkan domain Anda di server web (virtual host/`server_name`) agar permintaan dengan header Host asing ditolak.
3. Isi **SMTP** yang berfungsi, lalu set `LOKALOKA_MAIL_NOTIFICATIONS=true` dan `LOKALOKA_REQUIRE_VERIFIED_EMAIL=true`.
4. Admin: aktifkan 2FA di *Keamanan akun*, simpan kode pemulihan, lalu set `LOKALOKA_REQUIRE_2FA=admin`.
5. Ganti kata sandi akun demo (`admin@lokaloka.test`, dll.) atau jangan jalankan seeder demo di produksi. Hapus data demo.
6. Jika di belakang proxy/Cloudflare, atur *trusted proxies* sesuai dokumentasi Laravel agar IP pengguna terbaca benar (penting untuk pembatasan percobaan masuk).
7. Backup database berkala dan batasi akses SSH/phpMyAdmin. Perbarui PHP dan dependensi (`composer update`) secara berkala.
8. Beli/daftarkan domain mirip nama Anda (typosquatting) dan aktifkan SPF/DKIM/DMARC pada domain email agar email palsu atas nama Anda ditolak penerima.

**Upgrade dari Tahap 5:** salin `app, bootstrap, config, routes, resources, lang, database, public/css`, tambahkan blok Tahap 6 dari `.env.example` ke `.env`, lalu `php artisan optimize:clear` dan `php artisan migrate`. Akun lama otomatis dianggap terverifikasi dan diberi kode anti-phishing.

## Yang baru di Tahap 5

**Pembayaran** (pembeli memilih di checkout)
- **Bayar online (Midtrans Snap):** Virtual Account, e-wallet, QRIS. Begitu dibayar, pesanan otomatis berubah *Diproses* (tanpa konfirmasi manual). Status terbarui lewat webhook, pengecekan ke API Midtrans saat halaman pesanan dibuka, dan polling 5 detik.
- **Kode kedaluwarsa:** kode bayar berlaku `LOKALOKA_PAYMENT_WINDOW_MINUTES` (60 menit). Setelah itu halaman pesanan menawarkan **kode baru** selama pesanan belum kedaluwarsa (24 jam). Memilih ulang jenis pembayaran juga membuat kode baru dan membatalkan kode lama (mencegah bayar ganda).
- **Transfer bank manual** (alur lama) dan **COD** (toko mengaktifkan di Profil toko; maks `LOKALOKA_COD_MAX` per pesanan).
- Checkout beberapa toko = **satu kali bayar**. Pesanan yang dibatalkan padahal sudah dibayar otomatis masuk daftar **Perlu refund** (Admin → Pembayaran).

**Ongkir otomatis berdasarkan jarak:** jarak garis lurus pusat kota toko → kota tujuan × faktor jalan (1,4), tarif = dasar + per km, dibulatkan 500, maksimal `LOKALOKA_SHIP_MAX`. Koordinat dari tabel kota bawaan, atau OpenStreetMap Nominatim untuk kota lain (di-cache). Penjual bisa mengubah tarif dasar/per km atau memilih tarif tetap. Ini **perkiraan**, bukan tarif kurir resmi.

**Keuangan:** dana pembayaran online dipegang platform. Penjual melihat *Saldo & pencairan*, mengajukan pencairan (min `LOKALOKA_PAYOUT_MIN`), admin mentransfer manual lalu menandai di Admin → Pencairan dana. Komisi otomatis dipotong dari saldo. Pesanan dikirim yang tidak dikonfirmasi pembeli selesai otomatis setelah `LOKALOKA_AUTO_COMPLETE_DAYS` hari.

**Admin → Status integrasi:** daftar periksa kesiapan + tombol *Tes koneksi Midtrans* + alamat webhook.

### Langkah mengaktifkan Midtrans (sandbox → produksi)
1. Daftar di https://dashboard.midtrans.com, pilih environment **Sandbox**, buka *Settings → Access Keys*: salin **Server Key** dan **Client Key**.
2. Isi `.env`: `MIDTRANS_SERVER_KEY=...`, `MIDTRANS_CLIENT_KEY=...`, `MIDTRANS_IS_PRODUCTION=false`, lalu `php artisan config:clear`.
3. Di dashboard sandbox aktifkan kanal yang ingin ditampilkan (VA bank, GoPay/ShopeePay, QRIS) pada pengaturan Snap/Payment.
4. Buka Admin → Status integrasi → **Tes koneksi Midtrans** (harus hijau).
5. **Webhook** (agar status masuk seketika): Midtrans tidak bisa menghubungi `localhost`. Untuk uji lokal jalankan tunnel (mis. `ngrok http 8000`), lalu isi *Settings → Configuration → Payment Notification URL* dengan `https://<alamat-tunnel>/pembayaran/notifikasi`. Tanpa webhook sistem tetap berjalan lewat pengecekan otomatis, hanya sedikit tertunda.
   Jika webhook membalas 419, tambahkan di `bootstrap/app.php` dalam `->withMiddleware(function (Middleware $middleware) {...})`: `$middleware->validateCsrfTokens(except: ['pembayaran/notifikasi']);`
6. Uji transaksi dengan simulator pembayaran sandbox Midtrans (lihat dokumentasi Midtrans: Testing payment).
7. **Produksi:** lengkapi verifikasi bisnis di Midtrans, ganti ke Server/Client Key production, `MIDTRANS_IS_PRODUCTION=true`, set Notification URL production (HTTPS), `APP_DEBUG=false`.
8. **Penjadwal wajib berjalan** (kedaluwarsa kode/pesanan, auto-selesai): lokal `php artisan schedule:work`; server cron `* * * * * cd /path && php artisan schedule:run`.

> Memegang dana pembeli lalu mencairkannya ke penjual (model marketplace) dapat berkonsekuensi perizinan/pajak. Konsultasikan dengan Midtrans dan penasihat hukum/pajak sebelum meluncur.

**Upgrade dari Tahap 4:** salin `app, config, routes, resources, lang, database, public/css`, tambahkan blok Tahap 5 dari `.env.example` ke `.env` (isi kunci Midtrans bila siap), lalu `php artisan optimize:clear` dan `php artisan migrate`.

## Yang baru di Tahap 4

**Kesiapan operasional**
- **Lupa kata sandi** (`/lupa-sandi`). Selama `MAIL_MAILER=log`, tautan reset tidak dikirim lewat email melainkan ditulis ke `storage/logs/laravel.log`. Isi `MAIL_*` di `.env` untuk email sungguhan.
- **Notifikasi** (ikon lonceng) untuk semua peran: pesanan baru, bukti bayar, konfirmasi, pengiriman, pembatalan, persetujuan mitra, penawaran, lamaran, balasan ulasan. Email ikut terkirim bila `LOKALOKA_MAIL_NOTIFICATIONS=true`.
- **Pesanan kedaluwarsa otomatis**: belum dibayar > `LOKALOKA_ORDER_EXPIRY_HOURS` jam → dibatalkan, stok kembali. Perlu penjadwal: lokal `php artisan schedule:work` (biarkan terbuka); server cron `* * * * * php artisan schedule:run`. Uji manual: `php artisan orders:expire`.
- **Komisi platform** (`LOKALOKA_COMMISSION`, persen dari harga produk tanpa ongkir): tercatat per pesanan, tampil di laporan penjual, dan admin menandai lunas di menu Komisi.
- Halaman 404/403/419/429/500/503, sitemap (`/sitemap.xml`), meta SEO, halaman Syarat & Privasi (**templat, tinjau dengan penasihat hukum**).

**Ekosistem mitra**
| Jenis | Fitur |
|---|---|
| Supplier | Katalog bahan baku, menerima & menjawab permintaan penawaran |
| Seller | Cari bahan baku, minta penawaran ke supplier, jawab permintaan dari reseller/institusi, balas ulasan |
| Reseller | Cari produk (filter grosir), minta penawaran ke seller |
| Logistik | Kelola layanan & tarif, tampil di direktori publik `/logistik` |
| Institusi | Buat program (pengadaan/pendampingan/pelatihan), kelola pelamar; minta penawaran |
| Seller/Supplier/Reseller/Logistik | Peluang institusi + lamaran saya |

Permintaan penawaran (RFQ) hanya mencatat kesepakatan harga. Pembayaran dan pengiriman antar-mitra dilakukan di luar sistem.

**Skala nasional**: provinsi pada pendaftaran/profil mitra, direktori toko `/toko` dengan filter provinsi & kota.

**Belum dibuat (butuh akun/kunci pihak ketiga atau keputusan bisnis):** payment gateway (Midtrans/Xendit), ongkir real-time (RajaOngkir/Biteship), WhatsApp, chat, kupon, variasi produk, retur/komplain, verifikasi email, pencairan dana.

**Upgrade dari Tahap 3:** salin `app, config, routes, resources, lang, database, public/css`, tambahkan 4 baris `LOKALOKA_*` dari `.env.example` ke `.env`, lalu `php artisan optimize:clear` dan `php artisan migrate`.
Akun demo baru (kata sandi `password123`): `supplier@`, `reseller@`, `logistik@`, `institusi@lokaloka.test`.

## Yang baru di Tahap 3: pusat kendali admin

| Menu admin | Fungsi |
|---|---|
| Ringkasan | Tugas mendesak, statistik, pesanan & log terbaru |
| Laporan platform | Nilai transaksi, toko & produk teratas, grafik harian (7/30/90 hari/semua) |
| Pembeli | Cari/filter, detail (alamat, pesanan, ulasan), nonaktifkan/aktifkan, reset kata sandi sementara |
| Mitra | Filter status/jenis, detail, setujui, tolak, **tangguhkan**, aktifkan kembali |
| Produk | Moderasi: sembunyikan/tampilkan, hapus, filter toko/kategori/stok |
| Kategori | Tambah, ubah, hapus (diblokir bila masih dipakai) |
| Ulasan | Cari, filter rating, hapus ulasan melanggar |
| Pesanan | Filter status, detail + bukti bayar, batalkan (stok kembali), ekspor CSV |
| Log aktivitas | Jejak semua tindakan admin |
| Akun saya | Profil, foto, ganti kata sandi |

Akun nonaktif otomatis keluar dan tidak bisa masuk. Mitra ditangguhkan: toko & produk hilang dari katalog.
Akun demo baru: `diblokir@lokaloka.test`, `tangguh@lokaloka.test`.

**Upgrade dari Tahap 2:** salin `app, routes, resources, lang, database, public/css`, lalu `php artisan optimize:clear` dan `php artisan migrate` (menambah kolom users + tabel admin_logs).

## Memasang

Syarat: PHP 8.2+, Composer, MySQL (XAMPP) atau SQLite.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed      # menghapus semua tabel lalu mengisi data demo
php artisan storage:link
php artisan serve
```

Upgrade dari Tahap 1: salin folder `app`, `routes`, `resources`, `lang`, `database`, `public/css` lalu `php artisan migrate:fresh --seed`.
Bila ingin mempertahankan data Tahap 1, cukup `php artisan migrate` (toko lama harus mengisi rekening di Profil Toko sebelum bisa menerima pesanan).

## Akun demo (kata sandi `password123`)

| Peran | Email |
|---|---|
| Admin | admin@lokaloka.test |
| Pembeli (punya alamat, 5 pesanan di berbagai status) | pembeli@lokaloka.test |
| Penjual disetujui | dairi@ / siantar@ / medan@ / simalungun@lokaloka.test |
| Penjual menunggu verifikasi | calon@lokaloka.test |

Semua toko, produk, rekening ("Bank Demo 1234567890"), pesanan, dan ulasan di seeder **fiktif untuk demo**. Hapus sebelum produksi.

## Alur pembayaran (transfer manual)

```
Pembeli checkout ─► Menunggu pembayaran ─► (unggah bukti) ─► Menunggu konfirmasi
                                                                  │ penjual: sesuai / tolak
                                                                  ▼
                         Selesai ◄─ (pembeli: diterima) ◄─ Dikirim ◄─ Diproses
```
- Pembeli transfer ke rekening toko yang bersangkutan. Lokaloka **tidak memegang dana**.
- Bukti transfer disimpan di disk privat dan hanya bisa dibuka pembeli dan penjual pesanan itu.
- Pesanan dibatalkan (pembeli sebelum bayar, atau penjual) → stok dikembalikan otomatis.
- Satu pesanan = satu toko; keranjang multi-toko dipecah otomatis.

## Struktur data baru
`addresses`, `cart_items`, `wishlists`, `orders` (snapshot alamat), `order_items` (snapshot nama & harga), `reviews`; kolom baru `users.avatar_path` dan `shops.logo_path/banner_path/address/bank_*/shipping_cost`.

## Batasan yang disengaja (rencana Tahap 3)
- Ongkir masih **tarif flat per toko** yang diatur penjual; integrasi mitra logistik menyusul.
- Pesanan belum kedaluwarsa otomatis bila tidak dibayar (butuh scheduler).
- Belum ada notifikasi email/WhatsApp, chat pembeli-penjual, kupon, dan balasan penjual pada ulasan.
- Fitur khusus supplier, reseller, logistik, dan institusi (RFQ, kontrak pasokan) di Tahap 3.
- Aplikasi ini diperiksa dengan lint PHP dan pemeriksaan statis rute/tampilan, namun **belum dijalankan di server** dalam lingkungan pembuatan. Uji alur utama sebelum dipakai.

## Rilis Tahap 8 – fix5: UI pembayaran & ulasan platform
- Checkout: pilihan metode pembayaran kini berupa kartu (Bayar online / Transfer manual / COD), chip kanal (QRIS, VA, e-wallet), tombol bayar dinamis.
- Ulasan platform: halaman publik `/ulasan-platform` (rating, distribusi, tulis/ubah/hapus ulasan), bagian di beranda, tautan di footer & akun.
- Admin: menu "Ulasan platform" (sembunyikan, sematkan, balas, hapus).
- Migrasi baru: `2026_11_28_000001_create_platform_reviews` → jalankan `php artisan migrate`.

## Rilis Tahap 8 – fix6: slider hero & pendapatan per periode
- Beranda: banner hero berganti otomatis tiap 3 detik (4 slide bergambar, tombol panah & titik, jeda saat kursor di atasnya). Gambar SVG ada di `public/img/banner/`, ganti file dengan nama sama untuk memakai foto sendiri. Kartu promosi kanan juga bergambar.
- Admin: menu "Pendapatan per periode" (`/admin/laporan/periodik`): harian (30 hari), mingguan (12 minggu), bulanan (12 bulan), tahunan (5 tahun), kartu hari/minggu/bulan/tahun ini, jam berjalan, dan daftar pesanan terbaru dengan hari, tanggal, jam.
- Tidak ada migrasi baru.

## Rilis Tahap 8 – fix7: pendapatan per periode untuk mitra + faktur
- Mitra penjual: menu "Pendapatan per periode" (`/mitra/laporan/periodik`) — harian/mingguan/bulanan/tahunan, kartu hari/minggu/bulan/tahun ini, jam berjalan, kolom "Diterima toko".
- Klik baris periode (admin maupun mitra) untuk melihat rincian pesanan pada periode itu, tiap pesanan punya tombol **Faktur** (cetak).
- Logika dipusatkan di `App\Support\PeriodReport`. Tidak ada migrasi baru.

## Rilis Tahap 8 – fix8: laporan per periode untuk SEMUA mitra + ringkasan lengkap admin
- Semua mitra yang sudah disetujui punya laporan per hari/minggu/bulan/tahun (`/mitra/laporan/periodik`), kolomnya menyesuaikan jenis:
  Seller (pesanan, pendapatan, komisi, diterima toko + faktur), Supplier (permintaan masuk, disepakati, nilai), Reseller & Institusi (permintaan dikirim, nilai pengadaan; institusi + program & pelamar), Logistik (paket, terkirim, gagal/retur, ongkir).
- Ekspor CSV, kartu hari/minggu/bulan/tahun ini, jam berjalan, rincian per periode dan aktivitas terbaru (hari, tanggal, jam).
- Admin: ditambah "Ringkasan lengkap" (nilai transaksi, rata-rata, ongkir, diskon, komisi, metode pembayaran, status, toko/produk/pembeli teratas, pengguna & mitra baru, RFQ, paket, ulasan) + ekspor CSV.
- Kode ada di `App\Support\PeriodReport`, view bersama `resources/views/reports/`. Tidak ada migrasi baru.

## fix9: laporan per periode kini langsung di halaman "Laporan penjualan"
- Mitra seller: `/mitra/laporan` (Laporan penjualan) → bagian atas kini berisi tab harian/mingguan/bulanan/tahunan, kartu hari/minggu/bulan/tahun ini, jam, rincian + faktur, ekspor CSV.
- Admin: `/admin/laporan` (Laporan platform) → sama, ditambah ringkasan lengkap platform.
- Mitra non-seller tetap memakai menu "Laporan & pendapatan".

## fix10: pembayaran real-time (transfer manual ditiadakan)
- Checkout hanya **Bayar online** (QRIS/VA/e-wallet) dan **COD**. Pesanan lama bertransfer manual tetap bisa diproses.
- Halaman pesanan: nomor VA / QR tampil otomatis, cek status tiap 4 detik, tombol "Saya sudah bayar — cek status", banner "Pembayaran berhasil", notifikasi bila gagal (pesanan tetap menunggu pembayaran), tombol ganti metode.
- Panduan Midtrans lengkap: `PANDUAN_MIDTRANS.md`. Tidak ada migrasi baru.

## Rilis A: iklan & banner dikelola admin, kupon bergaya tiket, profil lengkap
- **Admin → Iklan & banner**: unggah foto sendiri untuk 5 posisi (slider utama, kartu samping, 4 kartu promo, banner lebar tengah, banner lebar bawah), atur judul/label/tombol/tautan, jadwal tayang, urutan, aktif/nonaktif, hitung klik. Posisi kosong memakai tampilan bawaan (`public/img/banner/*.svg`).
- **Beranda** ala marketplace: slider 3 detik, kupon untuk Anda, promo pilihan, banner tengah & bawah.
- **Kupon**: halaman `/promo` (kartu tiket, salin kode) dan daftar kupon yang bisa dipilih langsung di checkout.
- **Profil**: pembeli (tanggal lahir, jenis kelamin, skor kelengkapan), toko (jam operasional, WhatsApp, Instagram, skor kelengkapan, tampil di halaman toko), admin (skor + aktivitas terakhir).
- Migrasi baru `2026_11_29_000001_rilis_a_banners_profiles` → jalankan `php artisan migrate`. Pastikan `php artisan storage:link` sudah pernah dijalankan (foto banner disimpan di storage publik).

## Rilis A – fix1: banner berganti otomatis
- Kartu samping slider, banner lebar tengah, dan banner lebar bawah kini berganti foto otomatis tiap 3 detik (efek fade, tanpa tombol). Tiap posisi bisa memuat hingga 6 foto. Tanpa migrasi baru.

## Rilis B (bagian 1)
- Tombol "Kembali" otomatis di semua halaman pembeli, admin, dan mitra.
- Tombol "Pesanan diterima" baru muncul setelah kurir menandai paket terkirim (juga berlaku untuk auto-selesai).
- Saldo & pencairan: bisa mencairkan semua saldo atau hanya pesanan yang dicentang; minimal default Rp10.000 (`LOKALOKA_PAYOUT_MIN`).
- Menu "Mitra logistik" untuk penjual kini tetap di panel (`/mitra/cari-logistik`) dengan pencarian.
- Tidak ada migrasi baru.

## Rilis B (bagian 2)
- **Verifikasi email dengan kode 6 digit**: setelah mendaftar, pengguna memasukkan kode yang dikirim ke emailnya (berlaku 15 menit, maks. 5 percobaan, kirim ulang tiap 60 detik). Checkout, pembayaran online, ulasan, dan pencairan butuh email terverifikasi (`LOKALOKA_REQUIRE_VERIFIED_EMAIL=true`). Login Google langsung terverifikasi. Bila `MAIL_MAILER=log`, kode ditampilkan di halaman (mode demo) dan ditulis ke `storage/logs/laravel.log`.
- **Ongkir rasional**: dihitung dari jarak + berat produk (`weight_grams`) + layanan Hemat / Reguler / Instan (Instan hanya ≤ 40 km), lengkap dengan estimasi sampai dan rincian di checkout. Penjual bisa mengatur "Gratis ongkir untuk belanja di atas Rp…" di Profil toko. Env baru: `LOKALOKA_SHIP_PER_KG`, `LOKALOKA_SHIP_INSTANT_MAX_KM`.
- Migrasi baru: `2026_11_30_000001_rilis_b_email_code`, `2026_11_30_000002_rilis_b_shipping_service` (jalankan `php artisan migrate`).

## Rilis C
- **Komplain/retur:** pembeli mengajukan komplain (alasan, cerita, foto bukti) setelah paket tiba dan sebelum "Pesanan diterima". Dana tetap ditahan; penjual menyetujui (pesanan dibatalkan, masuk daftar refund) atau menyanggah (admin memutuskan). Menu: *Komplain saya* (pembeli), *Komplain* (penjual dan admin). Selama komplain berjalan, pesanan tidak bisa diselesaikan manual maupun otomatis.
- **Bersihkan database untuk demo dari nol:** `php artisan lokaloka:bersihkan` (minta ketik HAPUS). Menghapus semua pengguna non-admin, mitra, toko, produk, pesanan, pembayaran, chat, dan foto unggahan; mempertahankan akun admin, kategori, dan banner (tambahkan `--hapus-banner` untuk ikut menghapus banner). Bila belum ada admin, perintah meminta email dan kata sandi admin baru (atau `--admin-email=... --admin-password=...`).
- **OTP ke email sungguhan:** lihat `PANDUAN_EMAIL_GMAIL.md`. Admin tidak bisa menyetujui mitra yang emailnya belum terverifikasi.
- Dashboard mitra: Menunggu pembayaran, Siap dikemas dan dikirim, Saldo tersedia, Komplain.
- Migrasi baru: `2026_12_02_000001_rilis_c_complaints`.

## Rilis D4
- **Hanya dua jenis mitra:** *Mitra Penjual* (dulu Seller / UMKM) dan *Mitra Logistik*. Jenis Supplier, Reseller, dan Institusi dihapus dari pendaftaran, menu, route, dan dashboard (controller dan tampilan RFQ, bahan baku, program, dan peluang ikut dihapus).
- **Hapus akun mitra lama:** `php artisan lokaloka:hapus-mitra-lain` (minta ketik HAPUS). Menghapus akun supplier/reseller/institusi beserta datanya. Admin, pembeli, mitra penjual, dan mitra logistik tidak disentuh.
- Tidak ada migrasi baru.

## Rilis D5
- **Pendapatan mitra logistik:** saat penjual menyerahkan paket ke kurir mitra Lokaloka pada pesanan **bayar online**, ongkir (tarif kotor, termasuk bagian yang digratiskan toko) dicatat sebagai pendapatan kurir. Potongan platform **5%** (ubah lewat `LOKALOKA_COURIER_COMMISSION` di `.env`). Saldo kurir tersedia setelah pesanan selesai; pesanan bermasalah/refund tidak dihitung.
- **Saldo penjual** otomatis dikurangi ongkir yang diteruskan ke kurir mitra (tidak dihitung dua kali). Pesanan COD, transfer manual, atau kurir non-mitra tidak berubah.
- **Pencairan kurir:** menu *Pendapatan & pencairan* (mitra logistik): isi rekening, cairkan semua atau yang dipilih, batalkan pengajuan. Admin: menu *Pencairan kurir* (tandai sudah ditransfer + nomor referensi, atau tolak).
- Migrasi baru: `2026_12_03_000001_rilis_d5_courier_earnings` (kolom di `orders` dan `partners`, tabel `courier_payouts`).
- Pesanan yang sudah dikirim sebelum rilis ini tidak punya pendapatan kurir.

## Rilis D6
- **Paket gagal diantar / dikembalikan:** penjual wajib memilih salah satu di halaman pesanan: **Kirim ulang** (kurir mitra atau kurir lain, resi baru, maksimal `LOKALOKA_MAX_RESHIP` = 2 kali) atau **Batalkan dan kembalikan dana** (pesanan dibatalkan; refund online diproses admin lewat menu Pembayaran; stok kembali hanya bila paket dikembalikan ke penjual, bukan bila hilang).
- Pembeli diberi tahu otomatis dan melihat penjelasan di halaman pesanan; dana tetap ditahan platform dan tidak masuk saldo penjual selama masalah belum selesai.
- Ongkir kurir mitra hanya dibayar untuk pengiriman yang berakhir selesai; pesanan yang dibatalkan tidak membayar ongkir.
- Tidak ada migrasi baru.

## Rilis D7
- **Chat penjual dan kurir mitra** (jenis *Chat penjual dan kurir*): tombol *Chat kurir* di halaman pesanan penjual, *Chat penjual* di halaman paket kurir. Bisa saling kirim **foto** (JPG/PNG/WebP, maks. 3 MB, privat: hanya peserta dan admin). Foto juga bisa dikirim di chat pembeli dan toko.
- **COD dengan kurir mitra:** kartu *Setoran uang COD* di chat menampilkan rekening penjual (nama toko, pemilik, bank, nomor, atas nama, kontak) dan rincian uang. Kurir menagih tunai, mentransfer **total dikurangi ongkir** ke penjual (ongkir hak kurir), lalu mengirim *foto bukti transfer* dan *foto bukti paket diterima*. Bukti paket diterima otomatis menandai pengiriman **Terkirim**. Penjual menekan *Uang sudah saya terima* setelah mengecek mutasi rekening. Catatan: untuk COD tidak ada potongan platform atas ongkir.
- **Foto ulasan produk:** pembeli dapat melampirkan sampai 3 foto (JPG/PNG/WebP, maks. 2 MB) saat menulis ulasan. Foto tampil di halaman produk, ulasan penjual, akun pembeli, dan admin (admin yang menghapus ulasan ikut menghapus fotonya).
- Migrasi baru: `2026_12_04_000001_rilis_d7_chat_cod_review_photos`.

## Rilis D8
- Percakapan tiket bantuan (Pusat bantuan) dirapikan: gelembung pesan dengan foto profil, nama, label Admin, dan waktu; tidak ada lagi jarak kosong di atas teks.
- Mitra penjual kini tampil dengan **logo toko** (bukan huruf inisial) di sidebar, chat, dan tiket; bila belum ada logo, dipakai foto profil pribadi.
- Tidak ada migrasi baru.

## Rilis D9
- **Nama mitra, bukan nama asli:** di chat, notifikasi chat, dan tiket bantuan, mitra penjual tampil dengan nama toko dan mitra logistik dengan nama usaha. Rekening COD di chat kurir tidak lagi menampilkan nama pemilik.
- Menu penjual "Akun saya" kini bernama "Akun & profil usaha" (sama seperti mitra logistik).
- Kartu "Kelengkapan profil" dan "Kelengkapan toko" otomatis hilang bila sudah 100% lengkap.
- Tidak ada migrasi baru.
