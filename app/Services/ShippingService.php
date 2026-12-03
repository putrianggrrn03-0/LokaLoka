<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Shop;

/** Ongkir otomatis berdasarkan jarak antara kota toko dan kota tujuan. */
class ShippingService
{
    /** Jarak garis lurus (km) dua koordinat, rumus haversine. */
    public static function haversine(array $a, array $b): float
    {
        [$lat1, $lng1] = $a;
        [$lat2, $lng2] = $b;
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    public const SERVICES = [
        'hemat' => ['label' => 'Hemat', 'desc' => 'Paling murah, pengiriman lebih santai', 'mult' => 0.8, 'extra_days' => 2],
        'reguler' => ['label' => 'Reguler', 'desc' => 'Seimbang antara harga dan kecepatan', 'mult' => 1.0, 'extra_days' => 0],
        'instan' => ['label' => 'Instan', 'desc' => 'Tiba hari ini, khusus dalam kota', 'mult' => 1.8, 'extra_days' => 0],
    ];

    /** Estimasi hari sampai (reguler) berdasarkan jarak. */
    private static function etaDays(?float $km): array
    {
        if ($km === null) {
            return [2, 5];
        }

        return match (true) {
            $km <= 50 => [1, 2],
            $km <= 300 => [2, 4],
            $km <= 1000 => [4, 7],
            default => [6, 10],
        };
    }

    /**
     * Ongkir satu toko untuk satu layanan, lengkap dengan rinciannya.
     *
     * @return array{cost: int, km: ?float, mode: string, note: string, service: string, available: bool, eta: string, kg: int, parts: array<string,int>}
     */
    public function quote(Shop $shop, ?Address $address, int $grams = 0, string $service = 'reguler', int $subtotal = 0): array
    {
        $service = isset(self::SERVICES[$service]) ? $service : 'reguler';
        $cfg = config('lokaloka.shipping');
        $flat = (int) $shop->shipping_cost;
        $kg = max(1, (int) ceil(max(0, $grams) / 1000));
        $extraKg = $kg - 1;

        $km = null;
        $mode = 'fallback';
        $note = 'Pilih alamat untuk menghitung ongkir';
        $base = $flat;
        $weightFee = 0;

        if ($shop->ship_mode === 'flat') {
            $mode = 'flat';
            $note = 'Tarif tetap toko';
        } elseif ($address) {
            $shop->loadMissing('partner');
            $from = Geocoder::locate($shop->city, $shop->partner?->province);
            $to = Geocoder::locate($address->city, $address->province);
            if ($from && $to) {
                $km = round(max((float) $cfg['min_km'], self::haversine($from, $to) * (float) $cfg['road_factor']), 1);
                $baseFee = $shop->ship_base ?? (int) $cfg['base'];
                $perKm = $shop->ship_per_km ?? (int) $cfg['per_km'];
                $base = (int) round($baseFee + $perKm * $km);
                $weightFee = (int) round($extraKg * (int) $cfg['per_kg'] * (1 + min($km, 1500) / 500));
                $mode = 'distance';
                $note = 'Perkiraan '.number_format($km, 1, ',', '.').' km';
            } else {
                $note = 'Lokasi tidak dikenali, memakai tarif tetap toko';
            }
        }

        $def = self::SERVICES[$service];
        $available = true;
        if ($service === 'instan') {
            $available = $km !== null && $km <= (float) $cfg['instant_max_km'];
        }

        $subtotalFee = $base + $weightFee;
        $serviceFee = (int) round($subtotalFee * $def['mult']) - $subtotalFee;
        $step = max(1, (int) $cfg['round_to']);
        $gross = (int) (ceil(($subtotalFee + $serviceFee) / $step) * $step);
        $gross = min($gross, (int) $cfg['max']);
        $serviceFee = $gross - $subtotalFee; // sesudah pembulatan

        $freeMin = $shop->free_ship_min ? (int) $shop->free_ship_min : null;
        $free = $freeMin !== null && $subtotal >= $freeMin && $service !== 'instan' ? $gross : 0;

        [$d1, $d2] = self::etaDays($km);
        $d1 += $def['extra_days'];
        $d2 += $def['extra_days'];
        $eta = $service === 'instan' ? 'Hari ini' : ($d1 === $d2 ? "{$d1} hari" : "{$d1}–{$d2} hari");

        return [
            'cost' => $gross - $free,
            'km' => $km,
            'mode' => $mode,
            'note' => $note,
            'service' => $service,
            'available' => $available,
            'eta' => $eta,
            'kg' => $kg,
            'parts' => ['base' => $base, 'weight' => $weightFee, 'service' => $serviceFee, 'free' => $free],
        ];
    }
}
