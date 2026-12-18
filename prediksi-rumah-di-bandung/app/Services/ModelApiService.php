<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ModelApiService
{
    public function predict(array $d): float
    {
        $base = rtrim((string) config('services.model_api.url'), '/');
if ($base === '') {
    Log::error('MODEL_API_URL belum diisi di environment server.');
    throw new RuntimeException('Layanan prediksi belum dikonfigurasi di server.');
}
$url = $base . '/predict';

        try {
            $response = Http::withHeaders(['X-API-Key' => config('services.model_api.key')])
                ->acceptJson()
                ->timeout(30)
                ->post($url, [
                    'luas_tanah_m2'    => (float) $d['tanah'],
                    'luas_bangunan_m2' => (float) $d['bangunan'],
                    'kamar_tidur'      => (int) $d['kt'],
                    'kamar_mandi'      => (int) $d['km'],
                    'garasi'           => (int) $d['garasi'],
                    'latitude'         => (float) $d['lat'],
                    'longitude'        => (float) $d['lng'],
                    'ketinggian_mdpl'  => (float) $d['mdpl'],
                ]);
        } catch (\Throwable $e) {
            Log::error('Model API tidak bisa dihubungi: ' . $e->getMessage());
            throw new RuntimeException('Layanan prediksi tidak bisa dihubungi. Coba lagi nanti.');
        }

        if ($response->failed() || $response->json('predicted_price') === null) {
            Log::error('Model API gagal', ['status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('Layanan prediksi sedang bermasalah. Coba lagi nanti.');
        }

        return (float) $response->json('predicted_price');
    }
}