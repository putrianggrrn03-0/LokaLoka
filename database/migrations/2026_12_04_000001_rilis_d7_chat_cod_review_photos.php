<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('image_path', 255)->nullable();
            $table->string('kind', 20)->nullable(); // null = teks biasa; cod_proof | received_proof | cod_confirm
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('cod_remit_amount')->default(0);       // uang COD yang disetor kurir ke penjual
            $table->string('cod_remit_proof_path', 255)->nullable();           // foto bukti transfer kurir
            $table->timestamp('cod_remitted_at')->nullable();
            $table->timestamp('cod_remit_confirmed_at')->nullable();           // penjual mengonfirmasi uang diterima
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->json('photos')->nullable(); // daftar path foto ulasan (maks. 3)
        });
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn('photos'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['cod_remit_amount', 'cod_remit_proof_path', 'cod_remitted_at', 'cod_remit_confirmed_at']));
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn(['image_path', 'kind']));
    }
};
