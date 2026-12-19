<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiInsightService
{
    public function generate(array $in, int $harga): ?array
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-4-hydrogen');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $hargaRp = 'Rp ' . number_format($harga, 0, ',', '.');
        $prompt = "Kamu adalah analis properti profesional di Bandung Raya. "
            . "Berikan analisis singkat dalam bahasa Indonesia untuk properti berikut:\n"
            . "- Alamat: {$in['alamat']}\n"
            . "- Ketinggian: {$in['mdpl']} mdpl\n"
            . "- Luas tanah: {$in['tanah']} m², Luas bangunan: {$in['bangunan']} m²\n"
            . "- Kamar tidur: {$in['kt']}, Kamar mandi: {$in['km']}, Garasi: {$in['garasi']}\n"
            . "- Sertifikat: " . ($in['sertifikat'] ?? 'Tidak diisi') . ", Listrik: " . ($in['listrik'] ?? 'Tidak diisi') . ", Furnishing: " . ($in['furnishing'] ?? 'Tidak diisi') . "\n"
            . "- Deskripsi tambahan: " . ($in['deskripsi'] ?? '-') . "\n"
            . "- Estimasi harga model: {$hargaRp}\n\n"
            . "Kembalikan HANYA JSON valid dengan format persis seperti ini:\n"
            . '{"kelebihan":["poin 1","poin 2"],"kekurangan":["poin 1","poin 2"],"saran":["poin 1","poin 2"],"proyeksi":"1-2 kalimat proyeksi nilai 5 tahun ke depan"}';

        try {
            $res = Http::timeout(20)->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.4,
                ],
            ]);

            if (!$res->successful()) {
                Log::warning('Gemini API gagal', ['status' => $res->status(), 'body' => $res->body()]);
                return null;
            }

            $text = (string) $res->json('candidates.0.content.parts.0.text', '');
            $data = json_decode($text, true);

            if (
                !is_array($data)
                || !isset($data['kelebihan'], $data['kekurangan'], $data['saran'], $data['proyeksi'])
            ) {
                return null;
            }

            return [
                'kelebihan' => array_values((array) $data['kelebihan']),
                'kekurangan' => array_values((array) $data['kekurangan']),
                'saran' => array_values((array) $data['saran']),
                'proyeksi' => (string) $data['proyeksi'],
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini API error: ' . $e->getMessage());
            return null;
        }
    }
}
