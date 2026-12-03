<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('google_id', 64)->nullable()->unique();
        });

        // ---- Varian produk ----
        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('sku', 40)->nullable();
            $t->unsignedBigInteger('price');
            $t->unsignedInteger('stock')->default(0);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::table('cart_items', function (Blueprint $t) {
            $t->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->cascadeOnDelete();
        });
        Schema::table('cart_items', function (Blueprint $t) {
            $t->unique(['user_id', 'product_id', 'variant_id'], 'cart_user_product_variant_unique');
        });
        Schema::table('cart_items', function (Blueprint $t) {
            $t->dropUnique(['user_id', 'product_id']);
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $t->string('variant_name', 80)->nullable()->after('product_name');
        });

        // ---- Kupon & potongan ----
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('title', 120);
            $t->string('scope', 10)->default('platform');           // platform (dibiayai Lokaloka) | shop (dibiayai toko)
            $t->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type', 20);                                  // percent | fixed | free_shipping
            $t->unsignedBigInteger('value')->default(0);             // persen atau rupiah
            $t->unsignedBigInteger('max_discount')->nullable();
            $t->unsignedBigInteger('min_subtotal')->default(0);
            $t->unsignedInteger('quota')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->unsignedSmallInteger('per_user_limit')->default(1);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('coupon_uses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('amount')->default(0);
            $t->string('batch', 30)->nullable();                     // kode pesanan pertama dalam satu checkout
            $t->timestamps();
            $t->index(['coupon_id', 'user_id']);
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedBigInteger('coupon_id')->nullable();
            $t->string('coupon_code', 30)->nullable();
            $t->unsignedBigInteger('discount')->default(0);
            $t->string('discount_by', 10)->nullable();               // shop | platform
            $t->timestamp('delivered_at')->nullable();
        });

        // ---- Pengiriman & pelacakan ----
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('courier_partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $t->string('courier_name', 80);
            $t->string('tracking_number', 60)->index();
            $t->string('status', 20)->default('in_transit');
            $t->string('note', 255)->nullable();
            $t->timestamp('picked_up_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });

        Schema::create('shipment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20);
            $t->string('note', 255)->nullable();
            $t->string('location', 120)->nullable();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });

        // ---- Chat ----
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10);                                  // store | courier
            $t->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('other_id')->constrained('users')->cascadeOnDelete();
            $t->string('subject', 150)->nullable();
            $t->timestamp('last_message_at')->nullable()->index();
            $t->timestamps();
            $t->index(['kind', 'buyer_id', 'other_id', 'order_id']);
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->boolean('is_admin')->default(false);
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['conversation_id', 'id']);
        });

        // ---- Pusat bantuan (tiket) ----
        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();          // pelapor
            $t->foreignId('against_user_id')->nullable()->constrained('users')->nullOnDelete(); // pihak terkait
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 20);
            $t->string('subject', 150);
            $t->string('status', 20)->default('open');
            $t->string('priority', 10)->default('normal');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->text('resolution_note')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('last_activity_at')->nullable()->index();
            $t->timestamps();
            $t->index(['status', 'priority']);
        });

        Schema::create('ticket_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('channel', 10);                               // reporter | other | internal
            $t->text('body');
            $t->boolean('is_staff')->default(false);
            $t->timestamp('created_at')->nullable();
            $t->index(['ticket_id', 'channel']);
        });

        Schema::create('user_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['user_notes', 'ticket_messages', 'tickets', 'messages', 'conversations', 'shipment_events', 'shipments', 'coupon_uses', 'coupons'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
