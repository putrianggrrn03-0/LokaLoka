<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->unsignedInteger('free_ship_min')->nullable(); // subtotal minimal gratis ongkir (null = tidak ada)
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('ship_service', 12)->nullable();
            $table->string('ship_eta', 30)->nullable();
            $table->unsignedInteger('shipping_weight')->nullable(); // gram
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('free_ship_min'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['ship_service', 'ship_eta', 'shipping_weight']));
    }
};
