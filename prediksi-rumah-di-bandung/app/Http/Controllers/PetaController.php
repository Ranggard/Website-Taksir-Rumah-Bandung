<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Data untuk halaman Peta, dibaca dari tabel `properti`.
 * Koordinat dataset hanya satu titik per kecamatan, jadi data diringkas per kecamatan dan per kota/kabupaten.
 */
class PetaController extends Controller
{
    private const HARGA = ['all', '0-1', '1-2', '2-4', '4-99'];   // dalam miliar rupiah
    private const TINGGI = ['all', 'rendah', 'sedang', 'tinggi'];

    /** GET /api/peta?harga=...&tinggi=...  -> ringkasan per kecamatan dan per kota/kabupaten */
    public function data(Request $request): JsonResponse
    {
        $harga = in_array($request->query('harga'), self::HARGA, true) ? $request->query('harga') : 'all';
        $tinggi = in_array($request->query('tinggi'), self::TINGGI, true) ? $request->query('tinggi') : 'all';

        // Cache 10 menit. Setelah impor ulang dataset, jalankan: php artisan cache:clear
        $data = Cache::remember("peta:{$harga}:{$tinggi}", 600, fn () => $this->hitung($harga, $tinggi));

        return response()->json($data);
    }

    /** GET /api/peta/cari?q=...  -> kecamatan di dataset yang namanya cocok */
    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        $q = preg_replace('/^kecamatan\s+/i', '', $q);
        if (mb_strlen($q) < 2) {
            return response()->json(['hasil' => []], 422);
        }
        $kata = addcslashes($q, '%_\\');

        $hasil = DB::table('properti')
            ->selectRaw('kecamatan, kota_kab, COUNT(*) as n, AVG(latitude) as lat, AVG(longitude) as lng')
            ->where('kecamatan', 'like', "%{$kata}%")
            ->groupBy('kecamatan', 'kota_kab')
            ->orderByRaw('kecamatan LIKE ? DESC', ["{$kata}%"])
            ->orderBy('kecamatan')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'kecamatan' => $r->kecamatan,
                'nama' => "Kecamatan {$r->kecamatan}, {$r->kota_kab}",
                'n' => (int) $r->n,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
            ])
            ->all();

        return response()->json(['hasil' => $hasil]);
    }

    private function hitung(string $harga, string $tinggi): array
    {
        $q = DB::table('properti')
            ->select('kecamatan', 'kota_kab', 'harga', 'luas_tanah', 'luas_bangunan', 'latitude', 'longitude', 'mdpl');

        if (preg_match('/^(\d+)-(\d+)$/', $harga, $m)) {
            $q->where('harga', '>=', $m[1] * 1_000_000_000)->where('harga', '<', $m[2] * 1_000_000_000);
        }
        if ($tinggi === 'rendah') {
            $q->where('mdpl', '<', 800);
        } elseif ($tinggi === 'sedang') {
            $q->whereBetween('mdpl', [800, 1000]);
        } elseif ($tinggi === 'tinggi') {
            $q->where('mdpl', '>', 1000);
        }

        $rows = $q->get();

        $kecamatan = $rows->groupBy('kecamatan')->map(function (Collection $g, string $nama) {
            $h = $g->pluck('harga');
            $f = $g->first();
            return [
                'nama' => $nama,
                'kota' => $f->kota_kab,
                'lat' => (float) $f->latitude,
                'lng' => (float) $f->longitude,
                'mdpl' => (float) $f->mdpl,
                'n' => $g->count(),
                'median' => $this->median($h),
                'min' => (int) $h->min(),
                'max' => (int) $h->max(),
                'lt' => (int) round($g->avg('luas_tanah')),
                'lb' => (int) round($g->avg('luas_bangunan')),
            ];
        })->values();

        $wilayah = $rows->groupBy('kota_kab')->map(function (Collection $g, string $nama) use ($kecamatan) {
            $h = $g->pluck('harga');
            $kec = $kecamatan->where('kota', $nama);
            return [
                'nama' => $nama,
                'lat' => (float) $kec->avg('lat'),
                'lng' => (float) $kec->avg('lng'),
                'n' => $g->count(),
                'median' => $this->median($h),
                'min' => (int) $h->min(),
                'max' => (int) $h->max(),
            ];
        })->values();

        return [
            'total' => $rows->count(),
            'kecamatan' => $kecamatan->all(),
            'wilayah' => $wilayah->all(),
        ];
    }

    private function median(Collection $harga): int
    {
        $h = $harga->sort()->values();
        $n = $h->count();
        if ($n === 0) {
            return 0;
        }
        $t = intdiv($n, 2);
        return $n % 2 ? (int) $h[$t] : (int) round(($h[$t - 1] + $h[$t]) / 2);
    }
}
