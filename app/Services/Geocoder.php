<?php

namespace App\Services;

use App\Models\GeoPlace;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Koordinat perkiraan (pusat kota/kabupaten). Urutan: cache database → tabel bawaan → OpenStreetMap Nominatim.
 * Presisinya tingkat kota, cukup untuk estimasi ongkir, bukan navigasi.
 */
class Geocoder
{
    /** Pusat kota/kabupaten bawaan [lat, lng]. Kunci huruf kecil tanpa awalan "kota/kabupaten". */
    private const BUILTIN = [
        'medan' => [3.5952, 98.6722], 'pematangsiantar' => [2.9595, 99.0687], 'siantar' => [2.9595, 99.0687],
        'sidikalang' => [2.7456, 98.3167], 'dairi' => [2.7456, 98.3167], 'kabanjahe' => [3.1006, 98.4897],
        'karo' => [3.1006, 98.4897], 'tebing tinggi' => [3.3283, 99.1625], 'binjai' => [3.6001, 98.4854],
        'deli serdang' => [3.5486, 98.8744], 'lubuk pakam' => [3.5486, 98.8744], 'langkat' => [3.7556, 98.4586],
        'stabat' => [3.7556, 98.4586], 'simalungun' => [2.9500, 99.0900], 'asahan' => [2.9833, 99.6167],
        'kisaran' => [2.9833, 99.6167], 'batu bara' => [3.2000, 99.5000], 'labuhanbatu' => [2.1000, 99.8333],
        'rantauprapat' => [2.1000, 99.8333], 'padangsidimpuan' => [1.3720, 99.2753], 'sibolga' => [1.7427, 98.7792],
        'gunungsitoli' => [1.2833, 97.6167], 'tarutung' => [2.0200, 98.9650], 'tapanuli utara' => [2.0200, 98.9650],
        'toba' => [2.3333, 99.0667], 'balige' => [2.3333, 99.0667], 'samosir' => [2.6167, 98.7000],
        'humbang hasundutan' => [2.2667, 98.7667], 'pakpak bharat' => [2.6000, 98.2833],
        'banda aceh' => [5.5483, 95.3238], 'lhokseumawe' => [5.1801, 97.1507], 'padang' => [-0.9471, 100.4172],
        'bukittinggi' => [-0.3055, 100.3692], 'pekanbaru' => [0.5071, 101.4478], 'batam' => [1.0456, 104.0305],
        'tanjungpinang' => [0.9187, 104.4586], 'jambi' => [-1.6101, 103.6131], 'palembang' => [-2.9761, 104.7754],
        'bengkulu' => [-3.8004, 102.2655], 'bandar lampung' => [-5.4500, 105.2667], 'pangkalpinang' => [-2.1316, 106.1169],
        'jakarta' => [-6.2088, 106.8456], 'jakarta pusat' => [-6.1862, 106.8341], 'jakarta selatan' => [-6.2615, 106.8106],
        'jakarta barat' => [-6.1680, 106.7590], 'jakarta timur' => [-6.2250, 106.9004], 'jakarta utara' => [-6.1384, 106.8639],
        'bogor' => [-6.5950, 106.8166], 'depok' => [-6.4025, 106.7942], 'tangerang' => [-6.1783, 106.6319],
        'tangerang selatan' => [-6.2886, 106.7179], 'bekasi' => [-6.2383, 106.9756], 'serang' => [-6.1201, 106.1503],
        'bandung' => [-6.9175, 107.6191], 'cimahi' => [-6.8721, 107.5420], 'cirebon' => [-6.7320, 108.5523],
        'sukabumi' => [-6.9277, 106.9300], 'tasikmalaya' => [-7.3274, 108.2207], 'semarang' => [-6.9667, 110.4167],
        'surakarta' => [-7.5755, 110.8243], 'solo' => [-7.5755, 110.8243], 'yogyakarta' => [-7.7956, 110.3695],
        'magelang' => [-7.4797, 110.2177], 'purwokerto' => [-7.4242, 109.2302], 'surabaya' => [-7.2575, 112.7521],
        'malang' => [-7.9666, 112.6326], 'sidoarjo' => [-7.4478, 112.7183], 'kediri' => [-7.8480, 112.0178],
        'jember' => [-8.1845, 113.6681], 'denpasar' => [-8.6705, 115.2126], 'mataram' => [-8.5833, 116.1167],
        'kupang' => [-10.1772, 123.6070], 'pontianak' => [-0.0263, 109.3425], 'palangka raya' => [-2.2161, 113.9135],
        'banjarmasin' => [-3.3194, 114.5908], 'balikpapan' => [-1.2379, 116.8529], 'samarinda' => [-0.4917, 117.1500],
        'tarakan' => [3.3000, 117.6333], 'manado' => [1.4748, 124.8421], 'gorontalo' => [0.5435, 123.0568],
        'palu' => [-0.8917, 119.8707], 'makassar' => [-5.1477, 119.4327], 'kendari' => [-3.9985, 122.5120],
        'ambon' => [-3.6954, 128.1814], 'ternate' => [0.7833, 127.3667], 'jayapura' => [-2.5337, 140.7181],
        'sorong' => [-0.8762, 131.2558], 'manokwari' => [-0.8615, 134.0620],
    ];

    public static function normalize(string $city): string
    {
        $c = Str::lower(trim($city));
        $c = preg_replace('/^(kota administrasi|kota|kabupaten|kab\.?|kab)\s+/u', '', $c) ?? $c;

        return trim(preg_replace('/\s+/', ' ', $c) ?? $c);
    }

    /** @return array{0: float, 1: float}|null */
    public static function locate(?string $city, ?string $province = null): ?array
    {
        $city = trim((string) $city);
        if ($city === '') {
            return null;
        }

        $name = self::normalize($city);
        $key = $name.'|'.Str::lower(trim((string) $province));

        try {
            $cached = GeoPlace::where('place_key', $key)->first();
            if ($cached && $cached->lat !== null) {
                return [(float) $cached->lat, (float) $cached->lng];
            }
            // Pencarian yang gagal dicoba lagi paling cepat 1 hari kemudian.
            $recentlyFailed = $cached && $cached->updated_at && $cached->updated_at->gt(now()->subDay());
        } catch (\Throwable $e) {
            $cached = null;
            $recentlyFailed = true; // tabel belum dimigrasi: jangan memanggil jaringan
        }

        $found = self::BUILTIN[$name] ?? null;
        $source = 'builtin';

        if (! $found && ! $recentlyFailed && config('lokaloka.shipping.geocoder.enabled')) {
            $found = self::viaNominatim($city, $province);
            $source = 'nominatim';
        }

        try {
            GeoPlace::updateOrCreate(['place_key' => $key], [
                'lat' => $found[0] ?? null, 'lng' => $found[1] ?? null, 'source' => $source,
            ]);
        } catch (\Throwable $e) {
            // abaikan: cache hanya optimasi
        }

        return $found;
    }

    /** @return array{0: float, 1: float}|null */
    private static function viaNominatim(string $city, ?string $province): ?array
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders(['User-Agent' => config('lokaloka.shipping.geocoder.user_agent'), 'Accept-Language' => 'id'])
                ->get(config('lokaloka.shipping.geocoder.url'), [
                    'q' => trim($city.', '.$province.', Indonesia', ', '),
                    'format' => 'json', 'limit' => 1, 'countrycodes' => 'id',
                ]);

            $row = $response->ok() ? ($response->json()[0] ?? null) : null;

            return $row ? [(float) $row['lat'], (float) $row['lon']] : null;
        } catch (\Throwable $e) {
            Log::info('Geocoder gagal: '.$e->getMessage());

            return null;
        }
    }
}
