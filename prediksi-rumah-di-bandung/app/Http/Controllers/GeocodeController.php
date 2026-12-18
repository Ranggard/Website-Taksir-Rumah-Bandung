<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Pencarian alamat untuk halaman Prediksi.
 * Panggilan ke Nominatim dilakukan dari server (bukan dari browser).
 */
class GeocodeController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 3) {
            return response()->json(['hasil' => [], 'pesan' => 'Ketik minimal 3 karakter.'], 422);
        }

        // Cache 1 jam (batas Nominatim: 1 permintaan per detik). Hasil kosong tidak dicache.
        $kunci = 'geocode:' . md5(mb_strtolower($q));
        $hasil = Cache::get($kunci);

        if ($hasil === null) {
            $hasil = $this->nominatim($q);
            if ($hasil) {
                Cache::put($kunci, $hasil, 3600);
            }
        }

        return response()->json(['hasil' => $hasil, 'sumber' => 'nominatim']);
    }

    private function nominatim(string $q): array
    {
        try {
            $res = Http::withHeaders(['User-Agent' => 'TaksirRumahBandung/1.0 (proyek kuliah)'])
                ->timeout(10)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $q,
                    'format' => 'jsonv2',
                    'limit' => 8,
                    'countrycodes' => 'id',
                    // Kotak yang melingkupi Bandung Raya: barat,utara,timur,selatan. Poligon pastinya dicek di browser.
                    'viewbox' => '107.18,-6.69,107.94,-7.31',
                    'bounded' => 1,
                ]);
        } catch (\Throwable $e) {
            report($e);
            return [];
        }

        if ($res->failed()) {
            return [];
        }

        return collect($res->json())
            ->map(fn ($x) => ['nama' => $x['display_name'], 'lat' => (float) $x['lat'], 'lng' => (float) $x['lon']])
            ->all();
    }
}