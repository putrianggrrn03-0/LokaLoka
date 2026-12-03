<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->unique()->after('id');   // PO-240101-ABC123
            $table->string('reference', 120)->nullable()->after('admin_note'); // nomor referensi transfer bank
        });
    }

    public function down(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'reference']);
        });
    }
};
