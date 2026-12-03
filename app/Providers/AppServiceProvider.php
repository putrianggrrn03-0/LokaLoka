<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.lokaloka');

        // Semua tautan (termasuk email reset/verifikasi) memakai APP_URL, bukan header Host dari permintaan,
        // sehingga penyerang tidak bisa menyisipkan domain palsu ke email resmi (host header poisoning).
        if (config('lokaloka.security.force_root_url') && config('app.url')) {
            URL::forceRootUrl(config('app.url'));
        }
        if (config('lokaloka.security.force_https') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Email reset kata sandi: tautan aman + kode anti-phishing.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $path = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()], false);
            $link = rtrim((string) config('app.url'), '/').$path;
            $mail = (new MailMessage)
                ->subject('Atur ulang kata sandi · Lokaloka')
                ->line('Kami menerima permintaan mengatur ulang kata sandi akun Anda. Tautan berlaku '.config('auth.passwords.users.expire', 60).' menit.')
                ->action('Atur ulang kata sandi', $link)
                ->line('Jika bukan Anda yang meminta, abaikan email ini; kata sandi Anda tetap aman.');
            if (! empty($notifiable->antiphishing_code)) {
                $mail->line('Kode anti-phishing Anda: '.$notifiable->antiphishing_code.'. Email resmi Lokaloka selalu memuatnya. Lokaloka tidak pernah meminta kata sandi atau kode OTP lewat email, WhatsApp, atau telepon.');
            }

            return $mail;
        });

        // @rp($angka) => "Rp 12.500"
        Blade::directive('rp', fn (string $expression) => "<?php echo \\App\\Support\\Money::rp({$expression}); ?>");
    }
}
