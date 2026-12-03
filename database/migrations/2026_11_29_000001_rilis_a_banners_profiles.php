<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Iklan & banner yang dikelola admin (foto diunggah admin).
        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('placement', 12)->index();          // hero | side | tiles | strip | bottom
            $t->string('title', 80)->nullable();
            $t->string('subtitle', 140)->nullable();
            $t->string('cta_label', 30)->nullable();
            $t->string('link_url', 300)->nullable();
            $t->string('image_path');
            $t->string('badge', 24)->nullable();            // mis. "PROMO", "-30%"
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->date('birth_date')->nullable();
            $t->string('gender', 10)->nullable();
        });

        Schema::table('shops', function (Blueprint $t) {
            $t->string('opening_hours', 120)->nullable();
            $t->string('instagram', 60)->nullable();
            $t->string('whatsapp', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['birth_date', 'gender']));
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['opening_hours', 'instagram', 'whatsapp']));
    }
};
