<?php

return [
    // Komisi platform (persen dari subtotal produk, tanpa ongkir). 0 = tanpa komisi.
    'commission_percent' => (float) env('LOKALOKA_COMMISSION', 5),

    // Pesanan yang belum dibayar dibatalkan otomatis setelah sekian jam (stok dikembalikan).
    'order_expiry_hours' => (int) env('LOKALOKA_ORDER_EXPIRY_HOURS', 24),

    // Kirim juga email untuk setiap notifikasi (butuh MAIL_* di .env). Notifikasi dalam aplikasi selalu aktif.
    'mail_notifications' => (bool) env('LOKALOKA_MAIL_NOTIFICATIONS', false),

    'contact_email' => env('LOKALOKA_CONTACT_EMAIL', 'halo@lokaloka.test'),

    // ---- Pembayaran ----
    'payment' => [
        'midtrans' => [
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'client_key' => env('MIDTRANS_CLIENT_KEY'),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        ],
        // SIMULATOR pembayaran untuk uji coba lokal tanpa akun Midtrans. Hanya aktif bila: LOKALOKA_PAYMENT_SIMULATOR=true,
        // MIDTRANS_SERVER_KEY kosong, dan APP_ENV bukan production. Tidak ada uang sungguhan yang bergerak.
        'simulator' => (bool) env('LOKALOKA_PAYMENT_SIMULATOR', false),
        // Kode pembayaran (VA/QRIS/e-wallet) berlaku sekian menit. Setelah itu pembeli bisa minta kode baru
        // selama pesanannya sendiri belum kedaluwarsa (lihat order_expiry_hours).
        'window_minutes' => (int) env('LOKALOKA_PAYMENT_WINDOW_MINUTES', 60),
        // Batas nilai pesanan untuk COD (bayar di tempat), per pesanan.
        'cod_max_amount' => (int) env('LOKALOKA_COD_MAX', 1000000),
        // Pilihan metode yang ditampilkan di Snap per kanal. Nama mengikuti dokumentasi Midtrans (enabled_payments).
        // Hanya metode yang sudah diaktifkan di dashboard Midtrans Anda yang benar-benar muncul.
        'channels' => [
            'all' => ['label' => 'Semua metode online', 'methods' => null],
            'va' => ['label' => 'Virtual Account (BCA, BNI, BRI, Mandiri, Permata, dll.)', 'methods' => ['bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va', 'cimb_va', 'danamon_va', 'bsi_va']],
            'ewallet' => ['label' => 'E-wallet (GoPay, ShopeePay, DANA, OVO)', 'methods' => ['gopay', 'shopeepay', 'dana', 'ovo']],
            'qris' => ['label' => 'QRIS', 'methods' => ['other_qris']],
        ],
    ],

    // ---- Ongkir berdasarkan jarak ----
    'shipping' => [
        'base' => (int) env('LOKALOKA_SHIP_BASE', 8000),        // tarif dasar (Rp)
        'per_km' => (int) env('LOKALOKA_SHIP_PER_KM', 150),     // Rp per km
        'road_factor' => (float) env('LOKALOKA_SHIP_ROAD_FACTOR', 1.4), // jarak jalan ≈ jarak garis lurus × faktor
        'min_km' => (float) env('LOKALOKA_SHIP_MIN_KM', 3),
        'per_kg' => (int) env('LOKALOKA_SHIP_PER_KG', 2500),     // tambahan Rp per kg setelah 1 kg pertama (dikalikan faktor jarak)
        'instant_max_km' => (float) env('LOKALOKA_SHIP_INSTANT_MAX_KM', 40), // layanan Instan hanya untuk jarak dekat
        'round_to' => 500,
        'max' => (int) env('LOKALOKA_SHIP_MAX', 250000),
        'geocoder' => [
            'enabled' => (bool) env('LOKALOKA_GEOCODER', true),
            'url' => 'https://nominatim.openstreetmap.org/search',
            // Kebijakan OSM mewajibkan User-Agent yang mengenali aplikasi Anda. Ganti dengan nama/email Anda.
            'user_agent' => env('LOKALOKA_GEOCODER_UA', 'Lokaloka/1.0 (halo@lokaloka.test)'),
        ],
    ],

    // Pesanan berstatus "dikirim" otomatis selesai sekian hari setelah dikirim bila pembeli tidak konfirmasi.
    // Berapa kali penjual boleh mengirim ulang paket yang gagal/dikembalikan sebelum harus mengembalikan dana.
    'max_reship' => (int) env('LOKALOKA_MAX_RESHIP', 2),
    'auto_complete_days' => (int) env('LOKALOKA_AUTO_COMPLETE_DAYS', 7),

    // Minimal saldo untuk mengajukan pencairan dana (Rp).
    'payout_min' => (int) env('LOKALOKA_PAYOUT_MIN', 10000),
    // Potongan platform dari ongkir yang diterima mitra logistik (persen).
    'courier_commission_percent' => (float) env('LOKALOKA_COURIER_COMMISSION', 5),

    // ---- Keamanan (Tahap 6) ----
    'security' => [
        // Peran yang WAJIB mengaktifkan verifikasi 2 langkah (pisahkan koma), mis. "admin" atau "admin,seller". Kosong = opsional.
        'require_2fa' => array_values(array_filter(array_map('trim', explode(',', (string) env('LOKALOKA_REQUIRE_2FA', ''))))),
        // Bila true, pembeli harus verifikasi email sebelum checkout dan mitra sebelum mengajukan pencairan.
        'require_verified_email' => (bool) env('LOKALOKA_REQUIRE_VERIFIED_EMAIL', true),
        'login_max_attempts' => (int) env('LOKALOKA_LOGIN_MAX', 5),
        'login_lockout_minutes' => (int) env('LOKALOKA_LOGIN_LOCKOUT', 15),
        // Content-Security-Policy aktif. Matikan hanya untuk debugging.
        'csp' => (bool) env('LOKALOKA_CSP', true),
        // Paksa semua tautan memakai APP_URL (mencegah serangan Host header pada email reset/verifikasi). Default aktif di production.
        'force_root_url' => (bool) env('LOKALOKA_FORCE_ROOT_URL', env('APP_ENV') === 'production'),
        'force_https' => (bool) env('LOKALOKA_FORCE_HTTPS', env('APP_ENV') === 'production'),
    ],

    // ---- Google (Tahap 7): daftar/masuk/atur ulang sandi dengan akun Google ----
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // true = pendaftaran WAJIB memverifikasi email lewat Google (hanya berlaku bila kunci Google sudah diisi).
        'required_register' => (bool) env('LOKALOKA_GOOGLE_REQUIRED', true),
    ],
];
