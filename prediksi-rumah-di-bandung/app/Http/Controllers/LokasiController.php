<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LokasiController extends Controller
{
    private function validasi(Request $r): array
    {
        return $r->validate([
            'lat' => 'required|numeric|between:-7.25,-6.70',
            'lng' => 'required|numeric|between:107.40,107.90',
        ]);
    }

    // GET /api/reverse?lat=&lng=  -> alamat dari titik (Nominatim)
    public function reverse(Request $r)
    {
        $v = $this->validasi($r);
        $kunci = 'rev:' . round($v['lat'], 5) . ',' . round($v['lng'], 5);

        $nama = Cache::get($kunci);
        if (!$nama) {
            try {
                $res = Http::withHeaders([
                        // Nominatim mewajibkan User-Agent yang jelas. Ganti emailnya.
                        'User-Agent' => 'PrediksiRumahBandung/1.0 (tugas kuliah; tiasnurrohman16@gmail.com)',
                    ])
                    ->acceptJson()->timeout(10)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2',
                        'lat' => $v['lat'],
                        'lon' => $v['lng'],
                        'zoom' => 18,
                        'accept-language' => 'id',
                    ]);
                $nama = $res->successful() ? $res->json('display_name') : null;
            } catch (\Throwable $e) {
                Log::error('Reverse geocoding gagal: ' . $e->getMessage());
                return response()->json(['nama' => null], 502);
            }

            if (!$nama) {
                return response()->json(['nama' => null], 404);
            }
            Cache::put($kunci, $nama, now()->addDay());
        }

        return response()->json(['nama' => $nama]);
    }

    // GET /api/elevation?lat=&lng=  -> MDPL dari titik (Open-Meteo)
    public function elevation(Request $r)
    {
        $v = $this->validasi($r);
        $kunci = 'elv:' . round($v['lat'], 5) . ',' . round($v['lng'], 5);

        $mdpl = Cache::get($kunci);
        if ($mdpl === null) {
            try {
                $res = Http::acceptJson()->timeout(10)
                    ->get('https://api.open-meteo.com/v1/elevation', [
                        'latitude' => $v['lat'],
                        'longitude' => $v['lng'],
                    ]);
                $m = $res->successful() ? $res->json('elevation.0') : null;
            } catch (\Throwable $e) {
                Log::error('Elevation API gagal: ' . $e->getMessage());
                return response()->json(['mdpl' => null], 502);
            }

            if ($m === null) {
                return response()->json(['mdpl' => null], 502);
            }
            $mdpl = (int) round($m);
            Cache::put($kunci, $mdpl, now()->addDay());
        }

        return response()->json(['mdpl' => $mdpl]);
    }
}