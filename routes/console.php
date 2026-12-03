<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Detak jantung penjadwal (dipakai halaman Status integrasi)
Schedule::call(fn () => Illuminate\Support\Facades\Cache::put('lokaloka.heartbeat', now()->toIso8601String(), 3600))->everyMinute();

// Batalkan pesanan yang kedaluwarsa. Jalankan penjadwal: `php artisan schedule:work` (lokal) atau cron `schedule:run` (server).
Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('orders:autocomplete')->hourly()->withoutOverlapping();
