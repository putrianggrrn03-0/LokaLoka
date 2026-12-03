<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Mengosongkan seluruh data pengguna dan transaksi agar demo dimulai dari nol.
 * Yang dipertahankan: akun admin, kategori, banner (kecuali --hapus-banner), dan cache lokasi kota.
 */
class ResetData extends Command
{
    protected $signature = 'lokaloka:bersihkan
        {--admin-email= : Email admin baru bila belum ada akun admin}
        {--admin-password= : Kata sandi admin baru (min. 8 karakter, huruf + angka)}
        {--hapus-banner : Ikut hapus banner/iklan}
        {--tanpa-file : Jangan hapus foto unggahan di storage/app/public}
        {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua pengguna, mitra, produk, pesanan, dan data lain (sisakan admin dan kategori)';

    /** Tabel yang dikosongkan seluruhnya. */
    private const WIPE = [
        'addresses', 'admin_logs', 'app_notifications', 'cart_items', 'conversations', 'coupon_uses', 'coupons',
        'logistics_services', 'messages', 'order_items', 'orders', 'partners', 'password_reset_tokens', 'payments',
        'payouts', 'platform_reviews', 'product_variants', 'products', 'program_applications', 'programs', 'reviews',
        'rfqs', 'security_events', 'shipment_events', 'shipments', 'shops', 'supply_items', 'ticket_messages',
        'tickets', 'courier_payouts', 'user_notes', 'wishlists', 'complaints', 'complaint_messages', 'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs',
    ];

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Aplikasi berjalan di mode production. Tambahkan --force bila Anda yakin.');

            return self::FAILURE;
        }

        $this->warn('PERHATIAN: semua pengguna non-admin, mitra, toko, produk, pesanan, pembayaran, dan chat akan DIHAPUS PERMANEN.');
        $this->line('Dipertahankan: akun admin, kategori'.($this->option('hapus-banner') ? '' : ', banner').'.');

        if (! $this->option('force') && $this->ask('Ketik HAPUS (huruf besar) untuk melanjutkan') !== 'HAPUS') {
            $this->info('Dibatalkan. Tidak ada data yang berubah.');

            return self::SUCCESS;
        }

        $admins = User::where('role', 'admin')->count();
        if ($admins === 0) {
            $email = $this->option('admin-email') ?: $this->ask('Email untuk akun admin baru');
            $pass = $this->option('admin-password') ?: $this->secret('Kata sandi admin baru (min. 8 karakter, huruf + angka)');
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $pass) < 8 || ! preg_match('/[A-Za-z]/', (string) $pass) || ! preg_match('/\d/', (string) $pass)) {
                $this->error('Email tidak valid atau kata sandi kurang kuat. Tidak ada yang dihapus.');

                return self::FAILURE;
            }
        }

        $tables = array_merge(self::WIPE, $this->option('hapus-banner') ? ['banners'] : []);

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tables as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->truncate();
                    $this->line("  dikosongkan: {$t}");
                }
            }
            $removed = User::where('role', '!=', 'admin')->delete();
            $this->line("  pengguna non-admin dihapus: {$removed}");

            if ($admins === 0) {
                $user = new User(['name' => 'Admin Lokaloka', 'email' => $email, 'role' => 'admin']);
                $user->password = $pass;
                $user->save();
                $user->forceFill(['email_verified_at' => now()])->save();
                $this->info("Akun admin dibuat: {$email}");
            } else {
                User::where('role', 'admin')->update(['email_verified_at' => now()]);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (! $this->option('tanpa-file')) {
            $disk = storage_path('app/public');
            $n = 0;
            if (File::isDirectory($disk)) {
                foreach (File::directories($disk) as $dir) {
                    $keep = ! $this->option('hapus-banner') && basename($dir) === 'banners';
                    if (! $keep) {
                        $n += count(File::allFiles($dir));
                        File::deleteDirectory($dir);
                    }
                }
            }
            $this->line("  foto unggahan dihapus: {$n} berkas");
        }

        $this->info('Selesai. Database bersih, siap untuk demo dari nol.');
        $this->line('Berikutnya: php artisan optimize:clear lalu masuk sebagai admin.');

        return self::SUCCESS;
    }
}
