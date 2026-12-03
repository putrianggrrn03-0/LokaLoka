<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            // "Every Local Product Has a Story" - cerita di balik produk.
            $table->text('story')->nullable();
            $table->unsignedBigInteger('price');              // rupiah, tanpa desimal
            $table->unsignedBigInteger('wholesale_price')->nullable();
            $table->unsignedInteger('min_wholesale_qty')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('unit', 30)->default('pcs');
            $table->unsignedInteger('weight_grams')->default(0);
            $table->string('origin_city', 80);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
