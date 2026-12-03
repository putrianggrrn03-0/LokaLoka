<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->string('logo_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->text('address')->nullable();
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account', 40)->nullable();
            $table->string('bank_holder', 100)->nullable();
            // Ongkir flat per pesanan. Integrasi mitra logistik menyusul di tahap berikutnya.
            $table->unsignedInteger('shipping_cost')->default(15000);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'banner_path', 'address', 'bank_name', 'bank_account', 'bank_holder', 'shipping_cost']);
        });
    }
};
