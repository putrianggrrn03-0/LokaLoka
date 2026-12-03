<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Cache;

/** Daftar periksa kesiapan produksi: semua hal yang harus diatur pemilik (kunci API, URL webhook, penjadwal, email, dll.). */
class IntegrationController extends Controller
{
    public function index(PaymentService $payments)
    {
        $url = url('/pembayaran/notifikasi');
        $local = (bool) preg_match('#//(localhost|127\.0\.0\.1|.*\.test|.*\.local)(:|/|$)#', config('app.url'));
        $heartbeat = null;
        try {
            $heartbeat = Cache::get('lokaloka.heartbeat');
        } catch (\Throwable $e) {
        }
        $beat = $heartbeat ? \Illuminate\Support\Carbon::parse($heartbeat) : null;

        // [judul, status ok|warn|bad, keterangan]
        $checks = [
            ['Kunci server Midtrans', $payments->enabled() ? ($payments->simulator() ? 'warn' : 'ok') : 'bad', $payments->simulator()
                ? 'Mode SIMULATOR aktif (uji coba lokal, tanpa uang sungguhan). Untuk pembayaran sungguhan isi MIDTRANS_SERVER_KEY dan matikan LOKALOKA_PAYMENT_SIMULATOR.'
                : ($payments->enabled()
                ? 'Terisi. Mode: '.(config('lokaloka.payment.midtrans.is_production') ? 'PRODUCTION (uang sungguhan)' : 'SANDBOX (uji coba)')
                : 'Belum diisi. Isi MIDTRANS_SERVER_KEY di .env (atau LOKALOKA_PAYMENT_SIMULATOR=true untuk uji lokal) agar pembayaran online aktif.')],
            ['URL notifikasi Midtrans', $local ? 'warn' : 'ok', $local
                ? 'APP_URL masih alamat lokal. Midtrans tidak bisa menghubungi localhost; pakai tunnel (ngrok/cloudflared) atau hosting. Tanpa webhook, status tetap terbarui lewat pengecekan saat pembeli membuka halaman pesanan.'
                : 'Daftarkan alamat ini di Midtrans → Settings → Configuration → Payment Notification URL.'],
            ['Penjadwal (kedaluwarsa & auto-selesai)', $beat && $beat->gt(now()->subMinutes(10)) ? 'ok' : 'bad', $beat
                ? 'Terakhir berjalan '.$beat->diffForHumans().'.'
                : 'Belum pernah berjalan. Jalankan "php artisan schedule:work" (lokal) atau cron "schedule:run" tiap menit (server).'],
            ['Email', config('mail.default') === 'log' ? 'warn' : 'ok', config('mail.default') === 'log'
                ? 'MAIL_MAILER=log: email (reset kata sandi, notifikasi) hanya ditulis ke storage/logs. Isi pengaturan SMTP untuk mengirim sungguhan.'
                : 'Mailer: '.config('mail.default').'.'],
            ['Notifikasi email', config('lokaloka.mail_notifications') ? 'ok' : 'warn', config('lokaloka.mail_notifications') ? 'Aktif.' : 'Nonaktif (LOKALOKA_MAIL_NOTIFICATIONS=false). Notifikasi dalam aplikasi tetap berjalan.'],
            ['Geocoder (ongkir jarak)', config('lokaloka.shipping.geocoder.user_agent') === 'Lokaloka/1.0 (halo@lokaloka.test)' ? 'warn' : 'ok', 'Kota yang tidak ada di tabel bawaan dicari lewat OpenStreetMap. Ganti LOKALOKA_GEOCODER_UA dengan nama/email Anda sesuai kebijakan OSM.'],
            ['Tautan storage (foto)', is_link(public_path('storage')) || is_dir(public_path('storage')) ? 'ok' : 'bad', 'Jalankan "php artisan storage:link" bila foto produk tidak tampil.'],
            ['Mode produksi', config('app.debug') ? 'warn' : 'ok', config('app.debug') ? 'APP_DEBUG=true. Di server sungguhan set APP_DEBUG=false dan APP_ENV=production.' : 'APP_DEBUG=false.'],
            ['Google (daftar/masuk/atur ulang sandi)', \App\Services\GoogleService::enabled() ? 'ok' : 'warn', \App\Services\GoogleService::enabled() ? 'Aktif. Redirect URI di Google Cloud harus: '.\App\Services\GoogleService::redirectUri() : 'Belum diisi (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET). Pendaftaran berjalan tanpa verifikasi Google.'],
            ['Header keamanan & CSP', config('lokaloka.security.csp') ? 'ok' : 'warn', config('lokaloka.security.csp') ? 'Aktif (anti-clickjacking, anti-sniffing, pembatasan sumber skrip & tujuan form).' : 'CSP dimatikan (LOKALOKA_CSP=false). Aktifkan kembali untuk produksi.'],
            ['HTTPS', str_starts_with((string) config('app.url'), 'https://') ? 'ok' : ($local ? 'warn' : 'bad'), str_starts_with((string) config('app.url'), 'https://') ? 'APP_URL memakai HTTPS.' : 'APP_URL belum HTTPS. Wajib HTTPS di produksi (data login & pembayaran).'],
            ['Cookie sesi aman', config('session.secure') ? 'ok' : ($local ? 'warn' : 'bad'), config('session.secure') ? 'SESSION_SECURE_COOKIE=true.' : 'Set SESSION_SECURE_COOKIE=true di produksi (HTTPS) agar cookie sesi tidak bocor lewat HTTP.'],
            ['2FA untuk admin', \App\Models\User::where('role', 'admin')->whereNull('two_factor_confirmed_at')->exists() ? 'warn' : 'ok', \App\Models\User::where('role', 'admin')->whereNull('two_factor_confirmed_at')->exists() ? 'Ada admin tanpa 2FA. Aktifkan di Keamanan akun, lalu set LOKALOKA_REQUIRE_2FA=admin agar wajib.' : 'Semua admin memakai 2FA.'],
            ['2FA wajib (kebijakan)', count((array) config('lokaloka.security.require_2fa')) ? 'ok' : 'warn', count((array) config('lokaloka.security.require_2fa')) ? 'Wajib untuk: '.implode(', ', (array) config('lokaloka.security.require_2fa')).'.' : 'Belum wajib. Disarankan LOKALOKA_REQUIRE_2FA=admin di produksi.'],
            ['Verifikasi email pengguna', config('lokaloka.security.require_verified_email') ? 'ok' : 'warn', config('lokaloka.security.require_verified_email') ? 'Wajib sebelum checkout dan pencairan.' : 'Tidak wajib (LOKALOKA_REQUIRE_VERIFIED_EMAIL=false). Aktifkan di produksi setelah email (SMTP) berfungsi.'],
            ['Tautan memakai APP_URL', config('lokaloka.security.force_root_url') ? 'ok' : ($local ? 'warn' : 'bad'), config('lokaloka.security.force_root_url') ? 'Aktif: email reset/verifikasi tidak bisa dipalsukan lewat header Host.' : 'Aktifkan LOKALOKA_FORCE_ROOT_URL=true di produksi.'],
            ['Komisi platform', 'ok', config('lokaloka.commission_percent').'% (LOKALOKA_COMMISSION).'],
        ];

        return view('admin.integrations.index', ['checks' => $checks, 'webhook' => $url]);
    }

    /** Kirim email uji ke alamat admin untuk memastikan SMTP berfungsi. */
    public function mailTest(\Illuminate\Http\Request $request)
    {
        $to = $request->user()->email;
        try {
            \Illuminate\Support\Facades\Mail::raw('Ini email uji dari Lokaloka. Jika Anda membaca ini, pengiriman email berfungsi.', fn ($m) => $m->to($to)->subject('Email uji · Lokaloka'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Email gagal dikirim: '.\Illuminate\Support\Str::limit($e->getMessage(), 180));
        }
        if (config('mail.default') === 'log') {
            return back()->with('warning', 'MAIL_MAILER=log: email hanya ditulis ke storage/logs/laravel.log, tidak dikirim ke inbox.');
        }

        return back()->with('success', 'Email uji dikirim ke '.$to.'. Periksa inbox (dan folder spam).');
    }

    public function test(PaymentService $payments)
    {
        [$ok, $message] = $payments->ping();

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
