<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi tabel `properti` dari file CSV dataset.
 *
 *   php artisan properti:impor                  (memakai database/data/hasil_preprocessing_rumah.csv)
 *   php artisan properti:impor --fresh          (kosongkan tabel dulu, lalu isi ulang)
 */
class ImporProperti extends Command
{
    protected $signature = 'properti:impor {file=database/data/hasil_preprocessing_rumah.csv : Lokasi CSV relatif ke folder proyek} {--fresh : Kosongkan tabel sebelum impor}';
    protected $description = 'Impor dataset harga rumah dari CSV ke tabel properti';

    private const WAJIB = [
        'harga', 'luas_tanah_m2', 'luas_bangunan_m2', 'kamar_tidur', 'kamar_mandi', 'garasi',
        'latitude', 'longitude', 'ketinggian_mdpl', 'lokasi', 'kota_kabupaten',
    ];
    private const KOTA = [
        'Bandung City' => 'Kota Bandung',
        'Bandung Regency' => 'Kabupaten Bandung',
        'West Bandung Regency' => 'Kabupaten Bandung Barat',
    ];

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (!is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            DB::table('properti')->truncate();
        } elseif (DB::table('properti')->exists()) {
            $this->error('Tabel properti sudah berisi data. Jalankan dengan --fresh untuk mengisi ulang.');
            return self::FAILURE;
        }

        $fh = fopen($path, 'r');
        $header = fgetcsv($fh);
        $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF"); // buang BOM bila ada
        $idx = array_flip($header);

        foreach (self::WAJIB as $kolom) {
            if (!isset($idx[$kolom])) {
                $this->error("Kolom '{$kolom}' tidak ada di CSV.");
                return self::FAILURE;
            }
        }

        $batch = [];
        $masuk = 0;
        $lewat = 0;

        while (($r = fgetcsv($fh)) !== false) {
            if (count($r) < count($header) || trim((string) $r[$idx['harga']]) === '') {
                $lewat++;
                continue;
            }
            $kota = trim($r[$idx['kota_kabupaten']]);
            $batch[] = [
                'harga'         => (int) round((float) $r[$idx['harga']]),
                'kecamatan'     => trim($r[$idx['lokasi']]),
                'kota_kab'      => self::KOTA[$kota] ?? $kota,
                'kamar_tidur'   => (int) $r[$idx['kamar_tidur']],
                'kamar_mandi'   => (int) $r[$idx['kamar_mandi']],
                'garasi'        => (int) $r[$idx['garasi']],
                'luas_tanah'    => (int) $r[$idx['luas_tanah_m2']],
                'luas_bangunan' => (int) $r[$idx['luas_bangunan_m2']],
                'latitude'      => (float) $r[$idx['latitude']],
                'longitude'     => (float) $r[$idx['longitude']],
                'mdpl'          => round((float) $r[$idx['ketinggian_mdpl']], 2),
            ];

            if (count($batch) >= 1000) {
                DB::table('properti')->insert($batch);
                $masuk += count($batch);
                $batch = [];
                $this->line("  {$masuk} baris...");
            }
        }
        if ($batch) {
            DB::table('properti')->insert($batch);
            $masuk += count($batch);
        }
        fclose($fh);

        $this->info("Selesai: {$masuk} baris diimpor, {$lewat} baris dilewati.");
        $this->table(
            ['Kota/Kabupaten', 'Jumlah', 'Rata-rata harga (Rp)'],
            DB::table('properti')->selectRaw('kota_kab, COUNT(*) as n, ROUND(AVG(harga)) as rata')->groupBy('kota_kab')->get()
                ->map(fn ($x) => [$x->kota_kab, number_format($x->n, 0, ',', '.'), number_format($x->rata, 0, ',', '.')])->all()
        );
        return self::SUCCESS;
    }
}
