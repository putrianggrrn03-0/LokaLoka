# Panduan Pembayaran Real-Time (Midtrans Sandbox → Production)

Metode bayar di Lokaloka sekarang: **Bayar online** (QRIS, Virtual Account, e-wallet) dan **COD**.
Transfer manual + unggah bukti sudah ditiadakan untuk pesanan baru.

## 1. Daftar & ambil kunci (Sandbox, gratis, tanpa uang sungguhan)
1. Buka https://dashboard.midtrans.com/register lalu daftar dan verifikasi email.
2. Setelah masuk, pastikan pojok kiri atas bertuliskan **Sandbox** (bukan Production).
3. Menu **Settings → Access Keys**. Salin **Server Key** (`SB-Mid-server-...`) dan **Client Key** (`SB-Mid-client-...`).

## 2. Isi `.env`
Buka `C:\xampp\htdocs\Lokaloka\.env` dan isi/ubah:
```
MIDTRANS_SERVER_KEY=SB-Mid-server-XXXXXXXX
MIDTRANS_CLIENT_KEY=SB-Mid-client-XXXXXXXX
MIDTRANS_IS_PRODUCTION=false
LOKALOKA_PAYMENT_WINDOW_MINUTES=60
```
Lalu di PowerShell:
```
cd C:\xampp\htdocs\Lokaloka
php artisan config:clear
php artisan optimize:clear
```
Cek di **Admin → Integrasi**: "Kunci server Midtrans" harus hijau (SANDBOX).

## 3. Aktifkan metode bayar di Midtrans
Dashboard Midtrans (Sandbox) → **Settings → Snap Preferences / Payment** → pastikan QRIS, Bank Transfer (VA BCA/BNI/BRI/Permata), Mandiri Bill, GoPay/ShopeePay aktif.

## 4. Webhook (agar status berubah otomatis dalam detik)
Midtrans tidak bisa menghubungi `127.0.0.1`. Pakai tunnel saat uji lokal:
1. Daftar gratis di https://ngrok.com, lalu pasang: `winget install ngrok.ngrok` (atau unduh dari situs ngrok).
2. `ngrok config add-authtoken <TOKEN_ANDA>` (sekali saja).
3. Biarkan `php artisan serve` berjalan, buka PowerShell baru: `ngrok http 8000`
4. Salin alamat `https://xxxx.ngrok-free.app`.
5. Midtrans → **Settings → Configuration → Payment Notification URL** isi:
   `https://xxxx.ngrok-free.app/pembayaran/notifikasi` → Save.
   (Alamat ngrok gratis berubah tiap dijalankan ulang; perbarui lagi bila berubah.)
Tanpa webhook pun sistem tetap mengecek status ke Midtrans tiap 4 detik saat halaman pesanan terbuka dan lewat tombol "Saya sudah bayar — cek status".

## 5. Jalankan penjadwal (kedaluwarsa otomatis)
Di PowerShell terpisah: `php artisan schedule:work` — membatalkan kode bayar & pesanan yang lewat batas waktu (stok & kupon dikembalikan). Di hosting pakai cron `* * * * * php artisan schedule:run`.

## 6. Uji coba
1. Login pembeli → checkout → pilih **Bayar online** → jenis (QRIS / VA / E-wallet) → Bayar.
2. Di halaman Midtrans pilih metode. Setelah kembali ke halaman pesanan akan tampil nomor VA / QR.
3. Bayar lewat simulator resmi Midtrans: https://simulator.sandbox.midtrans.com
   - VA: pilih bank → masukkan nomor VA → Pay.
   - QRIS / GoPay: gunakan simulator QRIS/GoPay di situs yang sama.
4. Dalam beberapa detik halaman pesanan otomatis menampilkan **"Pembayaran berhasil"** dan status menjadi **Diproses**.
5. Uji gagal: di simulator pilih Deny/Failure atau biarkan kedaluwarsa → status tetap **Menunggu pembayaran**; pembeli bisa coba lagi atau ganti metode.

## 7. Alur status
| Kejadian | Status pesanan |
|---|---|
| Belum bayar | Menunggu pembayaran |
| settlement / capture | Otomatis Diproses (dibayar) |
| deny / failure | Tetap Menunggu pembayaran (bisa coba lagi) |
| expire / cancel | Kode lama hangus; buat kode baru. Lewat batas pesanan → Dibatalkan otomatis |

## 8. Pindah ke Production
1. Lengkapi data bisnis & dokumen di Midtrans untuk aktivasi akun Production.
2. Ganti `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` dengan kunci Production, `MIDTRANS_IS_PRODUCTION=true`, `APP_ENV=production`, `APP_DEBUG=false`.
3. Isi Payment Notification URL di dashboard **Production** dengan `https://domain-anda/pembayaran/notifikasi`.
4. Uji transaksi kecil sungguhan sebelum dibuka ke publik.

> Kunci Server jangan pernah dibagikan/di-commit. Jika bocor, buat ulang di Settings → Access Keys.
