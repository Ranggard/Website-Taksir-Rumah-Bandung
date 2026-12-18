<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properti', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('harga');              // rupiah
            $t->string('kecamatan', 60);                  // kolom lokasi
            $t->string('kota_kab', 30);                   // kolom kota_kabupaten
            $t->unsignedTinyInteger('kamar_tidur');
            $t->unsignedTinyInteger('kamar_mandi');
            $t->unsignedTinyInteger('garasi');
            $t->unsignedSmallInteger('luas_tanah');       // m2
            $t->unsignedSmallInteger('luas_bangunan');    // m2
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->decimal('mdpl', 8, 2);                    // kolom ketinggian_mdpl

            $t->index('kecamatan');
            $t->index('kota_kab');
            $t->index('harga');
            $t->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properti');
    }
};
