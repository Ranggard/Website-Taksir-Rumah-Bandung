<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aman dijalankan berulang: kalau tabel sudah ada, dilewati
        if (Schema::hasTable('riwayat')) {
            return;
        }

        Schema::create('riwayat', function (Blueprint $t) {
            $t->id();
            $t->string('user_email', 191)->index();
            $t->text('alamat');
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->integer('mdpl');
            $t->integer('tanah');
            $t->integer('bangunan');
            $t->integer('kt');
            $t->integer('km');
            $t->integer('garasi');
            $t->string('sertifikat', 20)->nullable();
            $t->string('listrik', 10)->nullable();
            $t->string('furnishing', 30)->nullable();
            $t->text('deskripsi')->nullable();
            $t->unsignedBigInteger('harga');
            $t->json('insight')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat');
    }
};