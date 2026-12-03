<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu pembayaran gateway bisa mencakup beberapa pesanan (satu per toko) dari satu checkout.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50)->unique();            // order_id di sisi Midtrans
            $table->string('provider', 20)->default('midtrans');
            $table->string('channel', 20)->default('all');   // all, va, ewallet, qris
            $table->unsignedBigInteger('amount');
            $table->text('order_ids')->nullable();           // JSON id pesanan yang tercakup
            $table->string('status', 20)->default('pending')->index(); // pending, paid, expired, failed, cancelled
            $table->string('payment_type', 40)->nullable();  // mis. bank_transfer, gopay, qris
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->longText('last_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->string('bank_account', 30);
            $table->string('bank_holder', 100);
            $table->string('status', 20)->default('requested')->index(); // requested, paid, rejected
            $table->text('admin_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('bank_transfer')->index(); // bank_transfer, gateway, cod
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('shipping_distance', 8, 1)->nullable();
            $table->foreignId('payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $table->string('refund_status', 20)->nullable()->index(); // needed, done
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('cod_enabled')->default(false);
            $table->string('ship_mode', 10)->default('distance'); // distance atau flat
            $table->unsignedInteger('ship_base')->nullable();
            $table->unsignedInteger('ship_per_km')->nullable();
        });

        Schema::create('geo_places', function (Blueprint $table) {
            $table->id();
            $table->string('place_key')->unique();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('source', 20)->default('builtin');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_places');
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['cod_enabled', 'ship_mode', 'ship_base', 'ship_per_km']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('payout_id');
            $t->dropConstrainedForeignId('payment_id');
            $t->dropColumn(['payment_method', 'shipping_distance', 'refund_status']);
        });
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('payments');
    }
};
