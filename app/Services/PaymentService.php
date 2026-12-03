<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi Midtrans Snap (redirect). Metode (VA, e-wallet, QRIS, dll.) dipilih pembeli di halaman Midtrans.
 * Kebenaran status selalu dikonfirmasi lewat Get Status API, bukan hanya isi notifikasi.
 */
class PaymentService
{
    /** Pembayaran online tersedia: lewat Midtrans sungguhan atau simulator uji coba. */
    public function enabled(): bool
    {
        return $this->live() || $this->simulator();
    }

    /** Kunci Midtrans terisi. */
    public function live(): bool
    {
        return filled(config('lokaloka.payment.midtrans.server_key'));
    }

    /** Simulator uji coba: tidak pernah aktif di production atau bila kunci Midtrans terisi. */
    public function simulator(): bool
    {
        return (bool) config('lokaloka.payment.simulator') && ! $this->live() && ! app()->isProduction();
    }

    private function key(): string
    {
        return (string) config('lokaloka.payment.midtrans.server_key');
    }

    private function snapUrl(): string
    {
        return config('lokaloka.payment.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiBase(): string
    {
        return config('lokaloka.payment.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    private function http()
    {
        return Http::withBasicAuth($this->key(), '')->acceptJson()->asJson()->timeout(15);
    }

    /**
     * Mulai (atau pakai ulang) pembayaran untuk sekelompok pesanan yang menunggu bayar.
     * Bila kode sebelumnya sudah kedaluwarsa, otomatis dibuatkan kode baru.
     */
    public function start(User $user, Collection $orders, string $channel = 'all'): Payment
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Pembayaran online belum diaktifkan oleh pengelola.');
        }

        $orders = $orders->filter(fn (Order $o) => $o->user_id === $user->id && $o->status === 'pending_payment' && $o->payment_method === 'gateway')->values();
        if ($orders->isEmpty()) {
            throw new RuntimeException('Tidak ada pesanan yang perlu dibayar.');
        }

        $channels = config('lokaloka.payment.channels');
        $channel = array_key_exists($channel, $channels) ? $channel : 'all';
        $amount = (int) $orders->sum('total');

        // Pakai ulang kode yang masih berlaku untuk kumpulan pesanan dan nilai yang sama.
        $existing = $orders->first()->payment;
        if ($existing && $existing->isActive() && $existing->amount === $amount
            && $existing->channel === $channel && $orders->every(fn ($o) => $o->payment_id === $existing->id)) {
            return $existing;
        }

        // Kode lama yang masih menunggu dibatalkan dulu agar tidak mungkin dibayar dua kali.
        if ($existing && $existing->status === 'pending') {
            $this->cancelRemote($existing);
            $existing->update(['status' => 'cancelled']);
        }

        $window = max(5, (int) config('lokaloka.payment.window_minutes'));
        $code = ($this->simulator() ? 'SIM' : 'LKL').now()->format('ymdHis').Str::upper(Str::random(6));
        $finishCode = $orders->first()->code;

        if ($this->simulator()) {
            return DB::transaction(function () use ($user, $orders, $code, $channel, $amount, $window) {
                $payment = Payment::create([
                    'user_id' => $user->id, 'code' => $code, 'provider' => 'simulator', 'channel' => $channel, 'amount' => $amount,
                    'order_ids' => $orders->pluck('id')->all(),
                    'redirect_url' => route('payments.sim', $code),
                    'expires_at' => now()->addMinutes($window),
                ]);
                Order::whereIn('id', $orders->pluck('id'))->update(['payment_id' => $payment->id]);

                return $payment;
            });
        }

        $body = [
            'transaction_details' => ['order_id' => $code, 'gross_amount' => $amount],
            'customer_details' => array_filter([
                'first_name' => Str::limit($user->name, 50, ''),
                'email' => $user->email,
                'phone' => $user->phone,
            ]),
            'item_details' => $orders->map(fn (Order $o) => [
                'id' => $o->code, 'price' => (int) $o->total, 'quantity' => 1,
                'name' => Str::limit('Pesanan '.$o->code.' · '.($o->shop->name ?? 'Lokaloka'), 50, ''),
            ])->all(),
            'expiry' => ['unit' => 'minutes', 'duration' => $window],
            'callbacks' => ['finish' => route('orders.show', $finishCode).'?bayar=kembali'],
        ];
        $methods = $channels[$channel]['methods'] ?? null;
        if ($methods) {
            $body['enabled_payments'] = $methods;
        }

        try {
            $response = $this->http()->post($this->snapUrl(), $body);
        } catch (\Throwable $e) {
            Log::warning('Midtrans tidak terjangkau: '.$e->getMessage());
            throw new RuntimeException('Layanan pembayaran sedang tidak dapat dihubungi. Coba lagi sebentar lagi.');
        }

        if (! $response->successful() || ! $response->json('redirect_url')) {
            Log::warning('Midtrans menolak pembuatan transaksi', ['status' => $response->status(), 'body' => $response->body()]);
            $msg = $response->status() === 401
                ? 'Kunci API Midtrans salah. Hubungi pengelola.'
                : 'Pembayaran belum dapat dibuat. '.Str::limit((string) ($response->json('error_messages.0') ?? ''), 140);
            throw new RuntimeException(trim($msg));
        }

        return DB::transaction(function () use ($user, $orders, $code, $channel, $amount, $response, $window) {
            $payment = Payment::create([
                'user_id' => $user->id, 'code' => $code, 'channel' => $channel, 'amount' => $amount,
                'order_ids' => $orders->pluck('id')->all(),
                'snap_token' => $response->json('token'), 'redirect_url' => $response->json('redirect_url'),
                'expires_at' => now()->addMinutes($window),
            ]);
            Order::whereIn('id', $orders->pluck('id'))->update(['payment_id' => $payment->id]);

            return $payment;
        });
    }

    /** Tanda tangan notifikasi: SHA512(order_id + status_code + gross_amount + server_key). */
    public function validSignature(array $data): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $f) {
            if (! isset($data[$f]) || ! is_scalar($data[$f])) {
                return false;
            }
        }
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$this->key());

        return hash_equals($expected, (string) $data['signature_key']);
    }

    /** Ambil status terbaru dari Midtrans. Null bila gagal/belum ada transaksi. */
    public function fetchStatus(Payment $payment): ?array
    {
        if (! $this->live() || $payment->provider === 'simulator') {
            return null;
        }
        try {
            $response = $this->http()->get($this->apiBase().'/'.rawurlencode($payment->code).'/status');
        } catch (\Throwable $e) {
            Log::info('Cek status Midtrans gagal: '.$e->getMessage());

            return null;
        }
        $json = $response->json();

        // 404 = pembeli belum membuka halaman bayar → tidak ada transaksi → anggap masih menunggu.
        return is_array($json) && isset($json['transaction_status']) ? $json : null;
    }

    /** Sinkronkan satu pembayaran dengan Midtrans (dibatasi agar tidak membanjiri API). */
    public function sync(Payment $payment, bool $force = false): Payment
    {
        if ($payment->status !== 'pending') {
            return $payment;
        }
        if (! $force) {
            try {
                if (! Cache::add('paysync:'.$payment->id, 1, 6)) {
                    return $payment;
                }
            } catch (\Throwable $e) {
                // cache tak tersedia: lanjut saja
            }
        }

        $status = $this->fetchStatus($payment);
        if ($status) {
            $this->apply($payment, $status);
        } elseif ($payment->expires_at && $payment->expires_at->isPast()) {
            $this->apply($payment, ['transaction_status' => 'expire', 'gross_amount' => $payment->amount]);
        }

        return $payment->refresh();
    }

    /** Petunjuk bayar (nomor VA / QR) dari status terakhir Midtrans; null bila belum dipilih. */
    public function instructions(?Payment $payment): ?array
    {
        if (! $payment || $payment->status !== 'pending' || ! $payment->last_payload) {
            return null;
        }
        $d = json_decode($payment->last_payload, true);
        if (! is_array($d) || empty($d['payment_type'])) {
            return null;
        }
        $type = (string) $d['payment_type'];
        $out = ['type' => $type, 'label' => null, 'bank' => null, 'va' => null, 'biller' => null, 'qr' => null, 'deeplink' => null];

        if ($type === 'bank_transfer') {
            $va = $d['va_numbers'][0] ?? null;
            $out['label'] = 'Virtual Account';
            if ($va) {
                $out['bank'] = strtoupper((string) ($va['bank'] ?? ''));
                $out['va'] = (string) ($va['va_number'] ?? '');
            } elseif (! empty($d['permata_va_number'])) {
                $out['bank'] = 'PERMATA';
                $out['va'] = (string) $d['permata_va_number'];
            }
        } elseif ($type === 'echannel') {
            $out['label'] = 'Mandiri Bill';
            $out['bank'] = 'MANDIRI';
            $out['biller'] = (string) ($d['biller_code'] ?? '');
            $out['va'] = (string) ($d['bill_key'] ?? '');
        } else {
            $out['label'] = $type === 'qris' ? 'QRIS' : strtoupper(str_replace('_', ' ', $type));
            foreach ((array) ($d['actions'] ?? []) as $a) {
                if (($a['name'] ?? '') === 'generate-qr-code') {
                    $out['qr'] = $a['url'] ?? null;
                }
                if (($a['name'] ?? '') === 'deeplink-redirect') {
                    $out['deeplink'] = $a['url'] ?? null;
                }
            }
        }

        return ($out['va'] || $out['qr'] || $out['deeplink']) ? $out : null;
    }

    /** Terapkan status dari Midtrans (notifikasi atau Get Status API). Aman dipanggil berulang (idempoten). */
    public function apply(Payment $payment, array $data): void
    {
        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = (string) ($data['fraud_status'] ?? 'accept');

        DB::transaction(function () use ($payment, $data, $status, $fraud) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            // Sudah dibayar: abaikan notifikasi terlambat/berurutan terbalik.
            if ($payment->status === 'paid') {
                return;
            }

            $payment->payment_type = $data['payment_type'] ?? $payment->payment_type;
            $payment->last_payload = json_encode($data, JSON_UNESCAPED_UNICODE);

            if (in_array($status, ['capture', 'settlement'], true) && $fraud !== 'deny') {
                $gross = (int) round((float) ($data['gross_amount'] ?? $payment->amount));
                if ($gross !== (int) $payment->amount) {
                    Log::warning('Nominal pembayaran tidak cocok', ['payment' => $payment->code, 'gross' => $gross, 'amount' => $payment->amount]);
                    Notifier::toAdmins('Nominal pembayaran tidak cocok', 'Pembayaran '.$payment->code.' masuk Rp '.number_format($gross, 0, ',', '.').' tetapi seharusnya Rp '.number_format($payment->amount, 0, ',', '.').'. Periksa manual di dashboard Midtrans.', route('admin.payments.index', [], false), 'payment');
                    $payment->save();

                    return;
                }
                $this->markPaid($payment);
            } elseif ($status === 'expire') {
                $payment->status = 'expired';
            } elseif ($status === 'cancel') {
                $payment->status = 'cancelled';
            } elseif (in_array($status, ['deny', 'failure'], true) || $fraud === 'deny') {
                $payment->status = 'failed';
            }
            $payment->save();
        });
    }

    private function markPaid(Payment $payment): void
    {
        $payment->status = 'paid';
        $payment->paid_at = now();
        $payment->save();

        $orders = Order::whereIn('id', $payment->order_ids ?? [])->with(['user', 'shop.partner.user'])->lockForUpdate()->get();
        $stray = [];

        foreach ($orders as $order) {
            if ($order->status === 'pending_payment') {
                $order->update(['status' => 'processing', 'paid_at' => now(), 'expires_at' => null, 'payment_note' => null]);
                Notifier::to($order->user, 'Pembayaran diterima · '.$order->code, 'Terima kasih! Penjual segera menyiapkan pesanan Anda.', route('orders.show', $order->code, false), 'payment');
                Notifier::to($order->shop->partner->user, 'Pesanan dibayar · '.$order->code, 'Pembayaran online sudah masuk. Segera proses dan kirim pesanan.', route('partner.orders.show', $order->code, false), 'order');
            } else {
                // Pesanan sudah dibatalkan/kedaluwarsa tetapi uangnya masuk: perlu dikembalikan.
                $order->update(['refund_status' => 'needed', 'paid_at' => $order->paid_at ?? now()]);
                $stray[] = $order->code;
            }
        }

        if ($stray) {
            Notifier::toAdmins('Perlu refund: pembayaran untuk pesanan batal', 'Pesanan '.implode(', ', $stray).' sudah dibatalkan tetapi pembayarannya masuk ('.$payment->code.'). Lakukan refund lewat dashboard Midtrans.', route('admin.payments.index', [], false), 'payment');
        }
    }

    /** Uji kunci API: memanggil Get Status untuk order yang tidak ada. 404 berarti kunci sah; 401 berarti kunci salah. */
    public function ping(): array
    {
        if ($this->simulator()) {
            return [true, 'Mode SIMULATOR aktif: pembayaran online hanya untuk uji coba (tanpa uang sungguhan). Isi MIDTRANS_SERVER_KEY untuk memakai Midtrans.'];
        }
        if (! $this->live()) {
            return [false, 'MIDTRANS_SERVER_KEY belum diisi di .env.'];
        }
        try {
            $r = $this->http()->get($this->apiBase().'/LOKALOKA-TES-KONEKSI/status');
        } catch (\Throwable $e) {
            return [false, 'Server tidak dapat menghubungi Midtrans: '.$e->getMessage()];
        }
        $code = (int) ($r->json('status_code') ?? $r->status());

        return match (true) {
            $code === 401 => [false, 'Kunci server ditolak Midtrans (401). Periksa MIDTRANS_SERVER_KEY dan mode sandbox/production.'],
            in_array($code, [200, 404], true) => [true, 'Terhubung ke Midtrans ('.(config('lokaloka.payment.midtrans.is_production') ? 'PRODUCTION' : 'SANDBOX').'). Kunci server valid.'],
            default => [false, 'Respons tak terduga dari Midtrans (kode '.$code.').'],
        };
    }

    /** Tandai kode bayar kedaluwarsa. Dipanggil penjadwal. */
    public function expireDue(): int
    {
        return Payment::where('status', 'pending')->whereNotNull('expires_at')->where('expires_at', '<', now())
            ->get()->each(fn (Payment $p) => $this->sync($p, true))->count();
    }

    /** Jika semua pesanan pada pembayaran ini sudah tidak menunggu bayar, batalkan kodenya di Midtrans. */
    public function closeIfUnneeded(?Payment $payment): void
    {
        if (! $payment || $payment->status !== 'pending') {
            return;
        }
        if ($payment->orders()->where('status', 'pending_payment')->exists()) {
            return;
        }
        $payment->update(['status' => 'cancelled']);
        $this->cancelRemote($payment);
    }

    private function cancelRemote(Payment $payment): void
    {
        if (! $this->live() || $payment->provider === 'simulator') {
            return;
        }
        try {
            $this->http()->post($this->apiBase().'/'.rawurlencode($payment->code).'/cancel');
        } catch (\Throwable $e) {
            // tidak kritis: kode akan kedaluwarsa sendiri
        }
    }
}
