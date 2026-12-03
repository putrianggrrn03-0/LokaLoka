# Panduan: kode OTP dikirim ke email sungguhan (Gmail)

Dengan pengaturan ini, setiap pendaftar baru menerima kode 6 digit di emailnya sendiri, dan kode **tidak lagi tampil di layar**.

## 1. Aktifkan verifikasi 2 langkah di akun Gmail pengirim
1. Buka https://myaccount.google.com/security dan masuk dengan Gmail yang akan jadi pengirim.
2. Pada bagian "Cara Anda login ke Google", pilih **Verifikasi 2 langkah** lalu aktifkan sampai selesai.

## 2. Buat App Password (sandi aplikasi)
1. Buka https://myaccount.google.com/apppasswords (menu ini hanya muncul bila langkah 1 sudah aktif).
2. Beri nama aplikasi, misalnya `Lokaloka`, lalu klik **Buat**.
3. Google menampilkan **16 huruf** (contoh: `abcd efgh ijkl mnop`). Salin, lalu hapus spasinya menjadi `abcdefghijklmnop`. Kode ini hanya tampil sekali.

## 3. Isi file `.env` di folder project
Cari baris `MAIL_...` dan ubah menjadi:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=abcdefghijklmnop
MAIL_FROM_ADDRESS="emailanda@gmail.com"
MAIL_FROM_NAME="Lokaloka"
```

Ganti `emailanda@gmail.com` dengan Gmail Anda dan `MAIL_PASSWORD` dengan App Password tadi (bukan kata sandi Gmail biasa). Jangan beri tanda kutip pada `MAIL_PASSWORD` dan jangan ada spasi.

## 4. Muat ulang konfigurasi
```
php artisan optimize:clear
```
Hentikan server (Ctrl + C) lalu jalankan lagi `php artisan serve`.

## 5. Uji
1. Masuk sebagai admin, buka **Status integrasi**, lalu klik tombol kirim email uji.
2. Daftar sebagai pembeli baru memakai email lain milik Anda. Kode 6 digit harus masuk ke email itu dalam beberapa detik (cek folder Spam bila belum ada).

## Masalah umum
| Gejala | Penyebab dan solusi |
| --- | --- |
| Muncul pesan "email gagal dikirim" | App Password salah, atau ada spasi/tanda kutip. Buat ulang dan salin ulang. |
| Menu App Passwords tidak ada | Verifikasi 2 langkah belum aktif, atau akun kantor/sekolah memblokirnya. Pakai Gmail pribadi. |
| Setelah mengubah `.env` tidak ada perubahan | Jalankan `php artisan optimize:clear` dan mulai ulang server. |
| Kode masih tampil di layar | `MAIL_MAILER` masih `log`. Ganti menjadi `smtp`. |
| Email masuk Spam | Wajar untuk Gmail pribadi. Tandai "Bukan spam" sebelum demo. |

Batas Gmail gratis sekitar 500 email per hari, cukup untuk demo.
