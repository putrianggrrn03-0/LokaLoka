<?php

namespace App\Console\Commands;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lokaloka hanya memakai dua jenis mitra: Mitra Penjual (seller) dan Mitra Logistik (logistics).
 * Perintah ini menghapus akun mitra jenis lain (supplier, reseller, institusi) beserta datanya.
 * Akun admin, pembeli, mitra penjual, dan mitra logistik TIDAK disentuh.
 */
class HapusMitraLain extends Command
{
    protected $signature = 'lokaloka:hapus-mitra-lain {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus akun mitra selain Mitra Penjual dan Mitra Logistik (supplier, reseller, institusi)';

    /** Peran yang dipertahankan. Semua peran mitra lain dihapus. */
    private const KEEP = ['seller', 'logistics'];

    public function handle(): int
    {
        $partners = Partner::whereNotIn('type', self::KEEP)->get(['id', 'user_id', 'type', 'business_name']);
        $userIds = User::whereNotIn('role', array_merge(['admin', 'buyer'], self::KEEP))->pluck('id')
            ->merge($partners->pluck('user_id'))->unique()->values();

        if ($userIds->isEmpty() && $partners->isEmpty()) {
            $this->info('Tidak ada akun mitra jenis lain. Tidak ada yang perlu dihapus.');

            return self::SUCCESS;
        }

        $this->warn('Akun berikut akan DIHAPUS PERMANEN beserta datanya:');
        foreach (User::whereIn('id', $userIds)->get(['id', 'name', 'email', 'role']) as $u) {
            $this->line("  - {$u->email} ({$u->role})");
        }

        if (! $this->option('force') && $this->ask('Ketik HAPUS (huruf besar) untuk melanjutkan') !== 'HAPUS') {
            $this->info('Dibatalkan. Tidak ada data yang berubah.');

            return self::SUCCESS;
        }

        $partnerIds = $partners->pluck('id');

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($partnerIds, $userIds) {
                $this->purge('program_applications', 'partner_id', $partnerIds);
                if (Schema::hasTable('programs') && Schema::hasTable('program_applications')) {
                    $programIds = DB::table('programs')->whereIn('partner_id', $partnerIds)->pluck('id');
                    $this->purge('program_applications', 'program_id', $programIds);
                }
                $this->purge('programs', 'partner_id', $partnerIds);
                $this->purge('supply_items', 'partner_id', $partnerIds);
                $this->purge('rfqs', 'requester_id', $partnerIds);
                $this->purge('rfqs', 'target_id', $partnerIds);

                $this->purge('app_notifications', 'user_id', $userIds);
                $this->purge('platform_reviews', 'user_id', $userIds);
                $this->purge('addresses', 'user_id', $userIds);
                $this->purge('user_notes', 'user_id', $userIds);
                $this->purge('sessions', 'user_id', $userIds);

                $this->purge('messages', 'user_id', $userIds);
                if (Schema::hasTable('conversations')) {
                    $convIds = DB::table('conversations')->whereIn('buyer_id', $userIds)->orWhereIn('other_id', $userIds)->pluck('id');
                    $this->purge('messages', 'conversation_id', $convIds);
                    $this->purge('conversations', 'id', $convIds);
                }

                $this->purge('partners', 'id', $partnerIds);
            });

            $removed = User::whereIn('id', $userIds)->delete();
            $this->info("Selesai. Akun dihapus: {$removed}.");
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->line('Berikutnya: php artisan optimize:clear');

        return self::SUCCESS;
    }

    private function purge(string $table, string $column, $ids): void
    {
        if ($ids->isEmpty() || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }
        DB::table($table)->whereIn($column, $ids)->delete();
    }
}
