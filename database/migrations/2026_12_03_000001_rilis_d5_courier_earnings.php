<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rekening pencairan untuk mitra (dipakai mitra logistik).
        Schema::table('partners', function (Blueprint $table) {
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account', 30)->nullable();
            $table->string('bank_holder', 100)->nullable();
        });

        // Pendapatan kurir mitra per pesanan (dicatat saat paket diserahkan ke kurir mitra).
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('shipping_subsidy')->default(0);      // ongkir yang digratiskan toko (ditanggung penjual)
            $table->unsignedBigInteger('courier_partner_id')->nullable()->index();
            $table->unsignedBigInteger('courier_fee')->default(0);           // ongkir kotor untuk kurir (hanya pesanan bayar online)
            $table->unsignedBigInteger('courier_commission')->default(0);    // potongan platform dari ongkir
            $table->unsignedBigInteger('courier_payout_id')->nullable()->index();
        });

        Schema::create('courier_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->unsignedBigInteger('partner_id')->index();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->string('bank_account', 30);
            $table->string('bank_holder', 100);
            $table->string('status', 20)->default('requested')->index(); // requested | paid | rejected | cancelled
            $table->string('admin_note', 300)->nullable();
            $table->string('reference', 120)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_payouts');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['shipping_subsidy', 'courier_partner_id', 'courier_fee', 'courier_commission', 'courier_payout_id']));
        Schema::table('partners', fn (Blueprint $t) => $t->dropColumn(['bank_name', 'bank_account', 'bank_holder']));
    }
};
