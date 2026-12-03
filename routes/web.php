<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Buyer;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConfirmPasswordController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogisticsDirectoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Partner;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// ---------- Publik (etalase) ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('product.show');
Route::get('/toko', [ShopController::class, 'index'])->name('shops.index');
Route::get('/toko/{shop:slug}', [ShopController::class, 'show'])->name('shop.show');
Route::view('/tentang', 'about')->name('about');
Route::get('/ulasan-platform', [\App\Http\Controllers\PlatformReviewController::class, 'index'])->name('platform.reviews');
Route::view('/syarat-ketentuan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/logistik', [LogisticsDirectoryController::class, 'index'])->name('logistics.directory');
Route::get('/promo', [\App\Http\Controllers\PromoController::class, 'index'])->name('promo');
Route::get('/iklan/{banner}', [\App\Http\Controllers\PromoController::class, 'go'])->whereNumber('banner')->middleware('throttle:60,1')->name('banner.go');

// ---------- Autentikasi ----------
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('/google/{mode}', [GoogleController::class, 'start'])->whereIn('mode', ['register', 'login', 'reset'])->middleware('throttle:20,1')->name('google.start');
    Route::get('/atur-ulang-google', [GoogleController::class, 'resetForm'])->name('password.google');
    Route::post('/atur-ulang-google', [GoogleController::class, 'resetStore'])->middleware('throttle:5,1')->name('password.google.store');
    Route::get('/masuk/verifikasi', [AuthController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/masuk/verifikasi', [AuthController::class, 'twoFactor'])->middleware('throttle:10,1')->name('login.2fa.verify');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/mitra/daftar', [AuthController::class, 'showPartnerRegister'])->name('partner.register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/lupa-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-sandi/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/atur-ulang-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Verifikasi email: tautan bertanda tangan dari email (boleh dibuka tanpa login).
Route::get('/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');
Route::get('/verifikasi-email/{id}/{hash}', [SecurityController::class, 'verify'])->middleware(['signed', 'throttle:10,1'])->whereNumber('id')->name('verification.verify');

// ---------- Keamanan akun (semua peran) ----------
Route::middleware(['auth', 'role:admin,buyer,seller,logistics'])->group(function () {
    // Pusat bantuan (tiket)
    Route::middleware('role:buyer,seller,logistics')->group(function () {
        Route::post('/ulasan-platform', [\App\Http\Controllers\PlatformReviewController::class, 'store'])->middleware('throttle:6,1')->name('platform.reviews.store');
        Route::delete('/ulasan-platform', [\App\Http\Controllers\PlatformReviewController::class, 'destroy'])->name('platform.reviews.destroy');
        Route::get('/bantuan', [HelpController::class, 'index'])->name('help.index');
        Route::get('/bantuan/baru', [HelpController::class, 'create'])->name('help.create');
        Route::post('/bantuan', [HelpController::class, 'store'])->middleware('throttle:10,1')->name('help.store');
        Route::get('/bantuan/{ticket:code}', [HelpController::class, 'show'])->name('help.show');
        Route::post('/bantuan/{ticket:code}/balas', [HelpController::class, 'reply'])->middleware('throttle:20,1')->name('help.reply');
        Route::post('/bantuan/{ticket:code}/tutup', [HelpController::class, 'close'])->name('help.close');
    });

    // Chat toko/kurir (admin memantau dan menengahi)
    Route::get('/faktur/{order:code}', [\App\Http\Controllers\InvoiceController::class, 'show'])->name('invoice.show');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/buka', [ChatController::class, 'open'])->name('chat.open');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->whereNumber('conversation')->name('chat.show');
    Route::get('/chat/{conversation}/pesan', [ChatController::class, 'poll'])->whereNumber('conversation')->middleware('throttle:60,1')->name('chat.poll');
    Route::post('/chat/{conversation}/kirim', [ChatController::class, 'send'])->whereNumber('conversation')->middleware('throttle:30,1')->name('chat.send');
    Route::get('/chat/{conversation}/gambar/{message}', [ChatController::class, 'image'])->whereNumber(['conversation', 'message'])->name('chat.image');
    Route::post('/chat/{conversation}/cod/bukti-transfer', [ChatController::class, 'codProof'])->whereNumber('conversation')->middleware('throttle:10,1')->name('chat.cod.proof');
    Route::post('/chat/{conversation}/cod/paket-diterima', [ChatController::class, 'receivedProof'])->whereNumber('conversation')->middleware('throttle:10,1')->name('chat.cod.received');
    Route::post('/chat/{conversation}/cod/konfirmasi', [ChatController::class, 'codConfirm'])->whereNumber('conversation')->middleware('throttle:10,1')->name('chat.cod.confirm');

    Route::get('/konfirmasi-sandi', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('/konfirmasi-sandi', [ConfirmPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.confirm.store');

    Route::prefix('keamanan')->name('security.')->middleware('throttle:20,1')->group(function () {
        Route::get('/', [SecurityController::class, 'show'])->name('show');
        Route::put('/kode-anti-phishing', [SecurityController::class, 'phrase'])->name('phrase');
        Route::post('/2fa/mulai', [SecurityController::class, 'startTwoFactor'])->name('2fa.start');
        Route::post('/2fa/aktifkan', [SecurityController::class, 'enableTwoFactor'])->name('2fa.enable');
        Route::post('/2fa/batal', [SecurityController::class, 'cancelTwoFactor'])->name('2fa.cancel');
        Route::post('/2fa/matikan', [SecurityController::class, 'disableTwoFactor'])->name('2fa.disable');
        Route::post('/2fa/pemulihan', [SecurityController::class, 'regenerateRecovery'])->name('2fa.recovery');
        Route::post('/keluarkan-perangkat', [SecurityController::class, 'logoutOthers'])->name('logout-others');
        Route::post('/kirim-verifikasi', [SecurityController::class, 'resendVerification'])->name('verify.resend');
    });
    Route::get('/verifikasi-email', [SecurityController::class, 'notice'])->name('verification.notice');
    Route::post('/verifikasi-email', [SecurityController::class, 'confirm'])->middleware('throttle:10,1')->name('verification.confirm');
});

// ---------- Webhook pembayaran (dipanggil server Midtrans; tanpa CSRF, diamankan tanda tangan SHA512) ----------
Route::post('/pembayaran/notifikasi', [PaymentWebhookController::class, 'midtrans'])
    ->withoutMiddleware(array_values(array_filter([
        'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
    ], 'class_exists')))
    ->middleware('throttle:120,1')
    ->name('payments.webhook');

// ---------- Notifikasi (semua peran) ----------
Route::middleware(['auth', 'role:admin,buyer,seller,logistics'])->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
});


// ---------- Area Pembeli ----------
Route::middleware(['auth', 'role:buyer'])->group(function () {
    // Keranjang & checkout
    Route::get('/keranjang', [Buyer\CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/tambah/{product}', [Buyer\CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
    Route::patch('/keranjang/{item}', [Buyer\CartController::class, 'update'])->middleware('throttle:120,1')->name('cart.update');
    Route::delete('/keranjang/{item}', [Buyer\CartController::class, 'destroy'])->name('cart.remove');
    Route::get('/checkout', [Buyer\CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/kupon', [Buyer\CheckoutController::class, 'coupon'])->middleware('throttle:20,1')->name('checkout.coupon');
    Route::post('/checkout', [Buyer\CheckoutController::class, 'store'])->middleware(['verified.email', 'throttle:10,1'])->name('checkout.store');

    // Wishlist
    Route::get('/wishlist', [Buyer\WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [Buyer\WishlistController::class, 'toggle'])->name('wishlist.toggle');

    // Pesanan
    Route::get('/pesanan', [Buyer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:code}', [Buyer\OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:code}/bayar', [Buyer\OrderController::class, 'proof'])->middleware('throttle:10,1')->name('orders.proof');
    Route::get('/pesanan/{order:code}/bukti', [Buyer\OrderController::class, 'proofImage'])->name('orders.proof.view');
    Route::post('/pesanan/{order:code}/bayar-online', [Buyer\PaymentController::class, 'start'])->middleware(['verified.email', 'throttle:10,1'])->name('orders.pay');
    Route::get('/simulator-bayar/{payment:code}', [Buyer\PaymentSimulatorController::class, 'show'])->name('payments.sim');
    Route::post('/simulator-bayar/{payment:code}', [Buyer\PaymentSimulatorController::class, 'pay'])->middleware('throttle:20,1')->name('payments.sim.pay');
    Route::get('/pesanan/{order:code}/status-bayar', [Buyer\PaymentController::class, 'status'])->name('orders.paystatus');
    Route::post('/pesanan/{order:code}/batal', [Buyer\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order:code}/terima', [Buyer\OrderController::class, 'receive'])->name('orders.receive');
    Route::post('/pesanan/{order:code}/ulasan/{item}', [Buyer\ReviewController::class, 'store'])->middleware('verified.email')->name('reviews.store');

    // Komplain / retur
    Route::get('/akun/komplain', [Buyer\ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/pesanan/{order:code}/komplain', [Buyer\ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/pesanan/{order:code}/komplain', [Buyer\ComplaintController::class, 'store'])->middleware(['verified.email', 'throttle:5,10'])->name('complaints.store');
    Route::get('/komplain/{complaint:code}', [Buyer\ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/komplain/{complaint:code}/balas', [Buyer\ComplaintController::class, 'reply'])->middleware('throttle:20,1')->name('complaints.reply');
    Route::post('/komplain/{complaint:code}/cabut', [Buyer\ComplaintController::class, 'withdraw'])->name('complaints.withdraw');

    // Akun
    Route::get('/akun', [Buyer\AccountController::class, 'index'])->name('account.index');
    Route::get('/akun/profil', [Buyer\AccountController::class, 'profile'])->name('account.profile');
    Route::put('/akun/profil', [Buyer\AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/akun/sandi', [Buyer\AccountController::class, 'updatePassword'])->middleware('throttle:5,1')->name('account.password');
    Route::get('/akun/ulasan', [Buyer\AccountController::class, 'reviews'])->name('account.reviews');

    // Buku alamat
    Route::get('/akun/alamat', [Buyer\AddressController::class, 'index'])->name('addresses.index');
    Route::get('/akun/alamat/baru', [Buyer\AddressController::class, 'create'])->name('addresses.create');
    Route::post('/akun/alamat', [Buyer\AddressController::class, 'store'])->name('addresses.store');
    Route::get('/akun/alamat/{address}/ubah', [Buyer\AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/akun/alamat/{address}', [Buyer\AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/akun/alamat/{address}', [Buyer\AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/akun/alamat/{address}/utama', [Buyer\AddressController::class, 'makeDefault'])->name('addresses.default');
});

// ---------- Area Mitra (dashboard terpisah) ----------
Route::middleware(['auth', 'role:seller,logistics'])
    ->prefix('mitra')->name('partner.')->group(function () {
        Route::get('/', [Partner\DashboardController::class, 'index'])->name('dashboard');

        // Profil & akun: semua jenis mitra
        Route::get('/profil', [Partner\ProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [Partner\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/sandi', [Partner\ProfileController::class, 'password'])->middleware('throttle:5,1')->name('password');

        // Fitur B2B: hanya mitra yang sudah disetujui
        Route::middleware('partner.approved')->group(function () {
            // Laporan per periode: semua jenis mitra
            Route::get('/laporan/periodik', [Partner\ReportController::class, 'periodic'])->name('report.periodic');

            // Mitra logistik
            Route::middleware('role:logistics')->group(function () {
                Route::get('/layanan', [Partner\LogisticsServiceController::class, 'index'])->name('services.index');
                Route::get('/layanan/baru', [Partner\LogisticsServiceController::class, 'create'])->name('services.create');
                Route::post('/layanan', [Partner\LogisticsServiceController::class, 'store'])->name('services.store');
                Route::get('/layanan/{service}/ubah', [Partner\LogisticsServiceController::class, 'edit'])->name('services.edit');
                Route::put('/layanan/{service}', [Partner\LogisticsServiceController::class, 'update'])->name('services.update');
                Route::delete('/layanan/{service}', [Partner\LogisticsServiceController::class, 'destroy'])->name('services.destroy');

                // Pengiriman yang ditugaskan kepada kurir mitra
                Route::get('/pengiriman', [Partner\ShipmentController::class, 'index'])->name('shipments.index');
                Route::get('/pengiriman/{shipment}', [Partner\ShipmentController::class, 'show'])->whereNumber('shipment')->name('shipments.show');
                Route::post('/pengiriman/{shipment}/status', [Partner\ShipmentController::class, 'update'])->whereNumber('shipment')->middleware('throttle:60,1')->name('shipments.update');

                // Pendapatan ongkir dan pencairan
                Route::get('/pendapatan', [Partner\CourierPayoutController::class, 'index'])->name('earnings.index');
                Route::get('/pendapatan/pencairan/{payout}', [Partner\CourierPayoutController::class, 'show'])->whereNumber('payout')->name('earnings.show');
                Route::post('/pendapatan/rekening', [Partner\CourierPayoutController::class, 'bank'])->middleware('throttle:10,1')->name('earnings.bank');
                Route::post('/pendapatan/cairkan', [Partner\CourierPayoutController::class, 'store'])->middleware(['verified.email', 'throttle:5,1'])->name('earnings.store');
                Route::post('/pendapatan/pencairan/{payout}/batal', [Partner\CourierPayoutController::class, 'cancel'])->whereNumber('payout')->name('earnings.cancel');
            });

            // Direktori: penjual mencari mitra logistik
            Route::get('/cari-logistik', [Partner\DirectoryController::class, 'logistics'])->middleware('role:seller')->name('directory.logistics');
        });

        // Seller: profil toko boleh diisi walau belum disetujui
        Route::middleware('role:seller')->group(function () {
            Route::get('/toko', [Partner\ShopController::class, 'edit'])->name('shop.edit');
            Route::put('/toko', [Partner\ShopController::class, 'update'])->name('shop.update');
        });

        // Seller yang sudah disetujui: operasional toko
        Route::middleware(['role:seller', 'partner.approved'])->group(function () {
            Route::get('/produk', [Partner\ProductController::class, 'index'])->name('products.index');
            Route::get('/produk/baru', [Partner\ProductController::class, 'create'])->name('products.create');
            Route::post('/produk', [Partner\ProductController::class, 'store'])->name('products.store');
            Route::get('/produk/{product}/ubah', [Partner\ProductController::class, 'edit'])->name('products.edit');
            Route::put('/produk/{product}', [Partner\ProductController::class, 'update'])->name('products.update');
            Route::delete('/produk/{product}', [Partner\ProductController::class, 'destroy'])->name('products.destroy');

            Route::get('/kupon', [\App\Http\Controllers\CouponController::class, 'index'])->name('coupons.index');
            Route::get('/kupon/baru', [\App\Http\Controllers\CouponController::class, 'create'])->name('coupons.create');
            Route::post('/kupon', [\App\Http\Controllers\CouponController::class, 'store'])->name('coupons.store');
            Route::get('/kupon/{coupon}/ubah', [\App\Http\Controllers\CouponController::class, 'edit'])->whereNumber('coupon')->name('coupons.edit');
            Route::put('/kupon/{coupon}', [\App\Http\Controllers\CouponController::class, 'update'])->whereNumber('coupon')->name('coupons.update');
            Route::delete('/kupon/{coupon}', [\App\Http\Controllers\CouponController::class, 'destroy'])->whereNumber('coupon')->name('coupons.destroy');

            Route::get('/pesanan', [Partner\OrderController::class, 'index'])->name('orders.index');
            Route::get('/pesanan/{order:code}', [Partner\OrderController::class, 'show'])->name('orders.show');
            Route::get('/pesanan/{order:code}/bukti', [Partner\OrderController::class, 'proofImage'])->name('orders.proof');
            Route::post('/pesanan/{order:code}/konfirmasi', [Partner\OrderController::class, 'confirm'])->name('orders.confirm');
            Route::post('/pesanan/{order:code}/tolak-bukti', [Partner\OrderController::class, 'rejectProof'])->name('orders.reject');
            Route::post('/pesanan/{order:code}/kirim', [Partner\OrderController::class, 'ship'])->name('orders.ship');
            Route::post('/pesanan/{order:code}/lacak', [Partner\OrderController::class, 'track'])->name('orders.track');
            Route::post('/pesanan/{order:code}/kirim-ulang', [Partner\OrderController::class, 'reship'])->middleware('throttle:10,1')->name('orders.reship');
            Route::post('/pesanan/{order:code}/refund', [Partner\OrderController::class, 'refund'])->middleware('throttle:10,1')->name('orders.refund');
            Route::post('/pesanan/{order:code}/batal', [Partner\OrderController::class, 'cancel'])->name('orders.cancel');

            Route::get('/saldo', [Partner\PayoutController::class, 'index'])->name('payouts.index');
            Route::get('/saldo/pencairan/{payout}', [Partner\PayoutController::class, 'show'])->whereNumber('payout')->name('payouts.show');
            Route::post('/saldo/pencairan/{payout}/batal', [Partner\PayoutController::class, 'cancel'])->whereNumber('payout')->name('payouts.cancel');
            Route::post('/saldo/cairkan', [Partner\PayoutController::class, 'store'])->middleware(['verified.email', 'throttle:5,1'])->name('payouts.store');
            Route::get('/komplain', [Partner\ComplaintController::class, 'index'])->name('complaints.index');
            Route::get('/komplain/{complaint:code}', [Partner\ComplaintController::class, 'show'])->name('complaints.show');
            Route::post('/komplain/{complaint:code}/balas', [Partner\ComplaintController::class, 'reply'])->middleware('throttle:20,1')->name('complaints.reply');
            Route::post('/komplain/{complaint:code}/setuju', [Partner\ComplaintController::class, 'agree'])->name('complaints.agree');
            Route::post('/komplain/{complaint:code}/sanggah', [Partner\ComplaintController::class, 'dispute'])->name('complaints.dispute');
            Route::get('/ulasan', [Partner\ReviewController::class, 'index'])->name('reviews.index');
            Route::post('/ulasan/{review}/balas', [Partner\ReviewController::class, 'reply'])->name('reviews.reply');
            Route::get('/laporan', [Partner\ReportController::class, 'index'])->name('report');
        });
    });

// ---------- Area Admin ----------
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('report');
        Route::get('/laporan/periodik', [Admin\ReportController::class, 'periodic'])->name('report.periodic');

        // Iklan & banner beranda
        Route::get('/banner', [Admin\BannerController::class, 'index'])->name('banners.index');
        Route::get('/banner/baru', [Admin\BannerController::class, 'create'])->name('banners.create');
        Route::post('/banner', [Admin\BannerController::class, 'store'])->name('banners.store');
        Route::get('/banner/{banner}/ubah', [Admin\BannerController::class, 'edit'])->whereNumber('banner')->name('banners.edit');
        Route::put('/banner/{banner}', [Admin\BannerController::class, 'update'])->whereNumber('banner')->name('banners.update');
        Route::post('/banner/{banner}/aktif', [Admin\BannerController::class, 'toggle'])->whereNumber('banner')->name('banners.toggle');
        Route::delete('/banner/{banner}', [Admin\BannerController::class, 'destroy'])->whereNumber('banner')->name('banners.destroy');

        // Pembeli
        Route::get('/pembeli', [Admin\BuyerController::class, 'index'])->name('buyers.index');
        Route::get('/pembeli/{buyer}', [Admin\BuyerController::class, 'show'])->name('buyers.show');
        Route::post('/pembeli/{buyer}/nonaktifkan', [Admin\BuyerController::class, 'suspend'])->name('buyers.suspend');
        Route::post('/pembeli/{buyer}/aktifkan', [Admin\BuyerController::class, 'activate'])->name('buyers.activate');
        Route::post('/pembeli/{buyer}/reset-sandi', [Admin\BuyerController::class, 'resetPassword'])->middleware('password.confirm')->name('buyers.password');

        // Mitra
        Route::get('/mitra', [Admin\PartnerController::class, 'index'])->name('partners.index');
        Route::get('/mitra/{partner}', [Admin\PartnerController::class, 'show'])->name('partners.show');
        Route::post('/mitra/{partner}/setujui', [Admin\PartnerController::class, 'approve'])->name('partners.approve');
        Route::post('/mitra/{partner}/tolak', [Admin\PartnerController::class, 'reject'])->name('partners.reject');
        Route::post('/mitra/{partner}/tangguhkan', [Admin\PartnerController::class, 'suspend'])->name('partners.suspend');
        Route::post('/mitra/{partner}/aktifkan', [Admin\PartnerController::class, 'reactivate'])->name('partners.reactivate');

        // Katalog: produk, kategori, ulasan
        Route::get('/produk', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::post('/produk/{product}/tampilkan', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/produk/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/kategori', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::get('/kategori/{category}/ubah', [Admin\CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/kategori/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/ulasan', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::delete('/ulasan/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Pesanan
        Route::get('/pembayaran', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/pembayaran/refund/{order:code}', [Admin\PaymentController::class, 'refundDone'])->middleware('password.confirm')->name('payments.refund');
        Route::get('/komplain', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/komplain/{complaint:code}', [Admin\ComplaintController::class, 'show'])->name('complaints.show');
        Route::post('/komplain/{complaint:code}/balas', [Admin\ComplaintController::class, 'reply'])->middleware('throttle:20,1')->name('complaints.reply');
        Route::post('/komplain/{complaint:code}/putuskan', [Admin\ComplaintController::class, 'resolve'])->name('complaints.resolve');
        Route::get('/pencairan', [Admin\PayoutController::class, 'index'])->name('payouts.index');
        Route::get('/pencairan/ekspor', [Admin\PayoutController::class, 'export'])->name('payouts.export');
        Route::post('/pencairan/{payout}/transfer', [Admin\PayoutController::class, 'pay'])->middleware('password.confirm')->name('payouts.pay');
        Route::post('/pencairan/{payout}/tolak', [Admin\PayoutController::class, 'reject'])->middleware('password.confirm')->name('payouts.reject');
        Route::get('/pencairan-kurir', [Admin\CourierPayoutController::class, 'index'])->name('courier-payouts.index');
        Route::post('/pencairan-kurir/{payout}/transfer', [Admin\CourierPayoutController::class, 'pay'])->whereNumber('payout')->middleware('password.confirm')->name('courier-payouts.pay');
        Route::post('/pencairan-kurir/{payout}/tolak', [Admin\CourierPayoutController::class, 'reject'])->whereNumber('payout')->middleware('password.confirm')->name('courier-payouts.reject');
        Route::get('/integrasi', [Admin\IntegrationController::class, 'index'])->name('integrations');
        Route::post('/integrasi/tes', [Admin\IntegrationController::class, 'test'])->name('integrations.test');
        Route::post('/integrasi/email-uji', [Admin\IntegrationController::class, 'mailTest'])->middleware('throttle:5,1')->name('integrations.mailtest');
        Route::get('/komisi', [Admin\CommissionController::class, 'index'])->name('commissions.index');
        Route::post('/komisi/{shop}/lunas', [Admin\CommissionController::class, 'markPaid'])->name('commissions.paid');
        Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/ekspor', [Admin\OrderController::class, 'export'])->name('orders.export');
        Route::get('/pesanan/{order:code}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('/pesanan/{order:code}/bukti', [Admin\OrderController::class, 'proofImage'])->name('orders.proof');
        Route::post('/pesanan/{order:code}/batal', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');

        // Sistem
        Route::get('/log', [Admin\LogController::class, 'index'])->name('logs');
        Route::get('/log-keamanan', [Admin\SecurityLogController::class, 'index'])->name('security');

        // Layanan pelanggan
        Route::get('/ulasan-platform', [Admin\PlatformReviewController::class, 'index'])->name('platform-reviews.index');
        Route::post('/ulasan-platform/{review}/tampil', [Admin\PlatformReviewController::class, 'toggle'])->whereNumber('review')->name('platform-reviews.toggle');
        Route::post('/ulasan-platform/{review}/sematkan', [Admin\PlatformReviewController::class, 'feature'])->whereNumber('review')->name('platform-reviews.feature');
        Route::post('/ulasan-platform/{review}/balas', [Admin\PlatformReviewController::class, 'reply'])->whereNumber('review')->name('platform-reviews.reply');
        Route::delete('/ulasan-platform/{review}', [Admin\PlatformReviewController::class, 'destroy'])->whereNumber('review')->name('platform-reviews.destroy');
        Route::get('/kupon', [\App\Http\Controllers\CouponController::class, 'index'])->name('coupons.index');
        Route::get('/kupon/baru', [\App\Http\Controllers\CouponController::class, 'create'])->name('coupons.create');
        Route::post('/kupon', [\App\Http\Controllers\CouponController::class, 'store'])->name('coupons.store');
        Route::get('/kupon/{coupon}/ubah', [\App\Http\Controllers\CouponController::class, 'edit'])->whereNumber('coupon')->name('coupons.edit');
        Route::put('/kupon/{coupon}', [\App\Http\Controllers\CouponController::class, 'update'])->whereNumber('coupon')->name('coupons.update');
        Route::delete('/kupon/{coupon}', [\App\Http\Controllers\CouponController::class, 'destroy'])->whereNumber('coupon')->name('coupons.destroy');
        Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/{user}', [Admin\UserController::class, 'show'])->whereNumber('user')->middleware('password.confirm')->name('users.show');
        Route::post('/pengguna/{user}/catatan', [Admin\UserController::class, 'addNote'])->whereNumber('user')->name('users.note');
        Route::delete('/pengguna/catatan/{note}', [Admin\UserController::class, 'deleteNote'])->whereNumber('note')->name('users.note.delete');
        Route::get('/tiket', [Admin\TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tiket/{ticket:code}', [Admin\TicketController::class, 'show'])->name('tickets.show');
        Route::post('/tiket/{ticket:code}/balas', [Admin\TicketController::class, 'reply'])->middleware('throttle:60,1')->name('tickets.reply');
        Route::post('/tiket/{ticket:code}/teruskan', [Admin\TicketController::class, 'forward'])->name('tickets.forward');
        Route::post('/tiket/{ticket:code}/ubah', [Admin\TicketController::class, 'update'])->name('tickets.update');
        Route::post('/tiket/{ticket:code}/tangani', [Admin\TicketController::class, 'assign'])->name('tickets.assign');
        Route::post('/tiket/{ticket:code}/selesai', [Admin\TicketController::class, 'resolve'])->name('tickets.resolve');
        Route::post('/tiket/{ticket:code}/buka-lagi', [Admin\TicketController::class, 'reopen'])->name('tickets.reopen');
        Route::post('/pengguna/{user}/reset-2fa', [Admin\SecurityLogController::class, 'resetTwoFactor'])->middleware('password.confirm')->name('users.reset2fa');
        Route::get('/akun', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('/akun', [Admin\AccountController::class, 'update'])->name('account.update');
        Route::put('/akun/sandi', [Admin\AccountController::class, 'password'])->middleware('throttle:5,1')->name('account.password');
    });
