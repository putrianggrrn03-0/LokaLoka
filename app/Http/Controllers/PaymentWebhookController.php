<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Penerima notifikasi HTTP Midtrans (dipanggil server Midtrans, bukan browser). */
class PaymentWebhookController extends Controller
{
    public function midtrans(Request $request, PaymentService $payments)
    {
        $data = $request->json()->all() ?: $request->all();

        if (! $payments->validSignature($data)) {
            Log::warning('Notifikasi Midtrans dengan tanda tangan tidak valid', ['ip' => $request->ip()]);
            \App\Services\Security::record('webhook_bad_signature', null, $request, 'order_id='.mb_substr((string) ($data['order_id'] ?? '-'), 0, 60));

            return response()->json(['message' => 'invalid signature'], 403);
        }

        $payment = Payment::where('code', (string) $data['order_id'])->first();
        if (! $payment) {
            // Mis. notifikasi uji dari dashboard Midtrans: jawab 200 agar tidak diulang terus.
            return response()->json(['message' => 'ignored']);
        }

        // Konfirmasi status ke API Midtrans (tidak hanya percaya isi notifikasi); bila gagal pakai isi notifikasi yang tanda tangannya sah.
        $payments->apply($payment, $payments->fetchStatus($payment) ?? $data);

        return response()->json(['message' => 'ok']);
    }
}
