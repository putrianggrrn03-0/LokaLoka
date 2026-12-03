<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu tabel untuk semua jenis mitra (seller, supplier, reseller, logistik, institusi).
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type', 20)->index();
            $table->string('business_name');
            $table->string('contact_phone', 30);
            $table->string('province', 80)->default('Sumatera Utara');
            $table->string('city', 80);
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            // pending | approved | rejected
            $table->string('status', 20)->default('pending')->index();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
