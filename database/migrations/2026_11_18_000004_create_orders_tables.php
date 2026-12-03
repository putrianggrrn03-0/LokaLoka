<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu pesanan = satu toko. Checkout multi-toko otomatis dipecah per toko.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            // pending_payment | awaiting_confirmation | processing | shipped | completed | cancelled
            $table->string('status', 30)->default('pending_payment')->index();

            // Snapshot alamat saat checkout (tidak berubah walau alamat diedit nanti).
            $table->string('recipient_name', 120);
            $table->string('recipient_phone', 30);
            $table->string('ship_province', 80);
            $table->string('ship_city', 80);
            $table->text('ship_address');
            $table->string('ship_postal', 10)->nullable();
            $table->text('note')->nullable();

            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total');

            $table->string('payment_proof_path')->nullable();
            $table->text('payment_note')->nullable();
            $table->string('courier', 60)->nullable();
            $table->string('tracking_number', 60)->nullable();
            $table->text('cancel_reason')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot nama dan harga supaya riwayat tetap benar walau produk diubah/dihapus.
            $table->string('product_name');
            $table->string('image_path')->nullable();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
