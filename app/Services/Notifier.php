<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Kirim notifikasi dalam aplikasi (selalu) dan email (opsional). Kegagalan di sini tidak boleh menggagalkan transaksi. */
class Notifier
{
    public static function to(?User $user, string $title, ?string $body = null, ?string $url = null, string $type = 'info'): void
    {
        if (! $user) {
            return;
        }

        try {
            AppNotification::create([
                'user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Notifikasi gagal disimpan: '.$e->getMessage());

            return;
        }

        if (config('lokaloka.mail_notifications') && $user->email) {
            try {
                $base = rtrim((string) config('app.url'), '/');
                $link = $url ? (str_starts_with($url, 'http') ? $url : $base.'/'.ltrim($url, '/')) : null;
                $text = $title."\n\n".($body ? $body."\n\n" : '').($link ? 'Buka: '.$link."\n\n" : '')
                    .($user->antiphishing_code ? "Kode anti-phishing Anda: {$user->antiphishing_code}\nEmail resmi Lokaloka selalu memuat kode ini. Kami tidak pernah meminta kata sandi atau kode OTP.\n\n" : '')
                    .'— Lokaloka';
                Mail::raw($text, fn ($m) => $m->to($user->email)->subject($title.' · Lokaloka'));
            } catch (\Throwable $e) {
                Log::warning('Email notifikasi gagal: '.$e->getMessage());
            }
        }
    }

    public static function toAdmins(string $title, ?string $body = null, ?string $url = null, string $type = 'info'): void
    {
        User::where('role', 'admin')->where('is_active', true)->get()
            ->each(fn ($admin) => self::to($admin, $title, $body, $url, $type));
    }

    public static function unreadCount(): int
    {
        $user = auth()->user();
        if (! $user) {
            return 0;
        }

        return \App\Support\Shopper::unread($user->id);
    }
}
