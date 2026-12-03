<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
            $table->string('antiphishing_code', 40)->nullable();
            $table->string('security_stamp', 40)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
            $table->timestamp('password_changed_at')->nullable();
        });

        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40)->index();
            $table->string('email', 190)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('device', 40)->nullable();      // sidik jari ringkas dari user-agent
            $table->string('user_agent', 255)->nullable();
            $table->string('detail', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Akun lama: dianggap sudah terverifikasi (agar tidak terkunci), diberi kode anti-phishing dan stempel sesi.
        DB::table('users')->orderBy('id')->each(function ($u) {
            DB::table('users')->where('id', $u->id)->update([
                'email_verified_at' => now(),
                'antiphishing_code' => self::code(),
                'security_stamp' => Str::random(32),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_verified_at', 'antiphishing_code', 'security_stamp', 'two_factor_secret', 'two_factor_recovery', 'two_factor_confirmed_at', 'two_factor_last_step', 'password_changed_at']);
        });
    }

    private static function code(): string
    {
        $w = ['BIRU', 'KOPI', 'RENDANG', 'ULOS', 'DANAU', 'TOBA', 'SIRIH', 'KELAPA', 'JERUK', 'LADA', 'ANGSA', 'MERAK', 'LAUT', 'BUKIT', 'BUNGA', 'PADI'];

        return $w[array_rand($w)].'-'.$w[array_rand($w)].'-'.random_int(10, 99);
    }
};
