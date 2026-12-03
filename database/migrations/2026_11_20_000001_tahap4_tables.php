<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Token reset kata sandi (dibuat hanya bila belum ada, karena migrasi bawaan Laravel mungkin sudah dihapus).
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->default('info');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('status');
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('commission_amount')->default(0);
            $table->timestamp('commission_paid_at')->nullable();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
        });

        // Supplier: katalog bahan baku
        Schema::create('supply_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('kg');
            $table->unsignedBigInteger('price')->nullable(); // harga indikatif per satuan
            $table->unsignedInteger('min_order')->default(1);
            $table->string('origin_city', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Permintaan penawaran (RFQ): seller→supplier, reseller/institusi→seller
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('target_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('supply_item_id')->nullable()->constrained('supply_items')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('qty');
            $table->string('unit', 30)->default('pcs');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('open'); // open, quoted, accepted, declined, cancelled
            $table->unsignedBigInteger('quote_price')->nullable(); // per satuan
            $table->text('quote_note')->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamps();
            $table->index(['target_id', 'status']);
            $table->index(['requester_id', 'status']);
        });

        // Mitra logistik: layanan & tarif
        Schema::create('logistics_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('coverage')->nullable();
            $table->unsignedBigInteger('price_per_kg')->default(0);
            $table->unsignedBigInteger('min_charge')->default(0);
            $table->unsignedTinyInteger('eta_min')->default(1);
            $table->unsignedTinyInteger('eta_max')->default(3);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Institusi: program pengadaan / pendampingan / pelatihan
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('kind', 20)->default('pengadaan');
            $table->text('description');
            $table->string('region', 120)->nullable();
            $table->unsignedInteger('quota')->nullable();
            $table->date('deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('program_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('status', 20)->default('submitted'); // submitted, accepted, declined
            $table->text('response_note')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_applications');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('logistics_services');
        Schema::dropIfExists('rfqs');
        Schema::dropIfExists('supply_items');
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn(['reply', 'replied_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['expires_at', 'commission_rate', 'commission_amount', 'commission_paid_at']));
        Schema::dropIfExists('app_notifications');
    }
};
