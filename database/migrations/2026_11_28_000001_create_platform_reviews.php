<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // satu ulasan per pengguna (boleh diubah)
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 600);
            $table->string('role_label', 20)->default('Pembeli');   // Pembeli, Penjual, Pemasok, Kurir, ...
            $table->string('status', 12)->default('published');     // published | hidden
            $table->boolean('is_featured')->default(false);
            $table->string('reply', 500)->nullable();               // balasan admin
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'is_featured', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_reviews');
    }
};
