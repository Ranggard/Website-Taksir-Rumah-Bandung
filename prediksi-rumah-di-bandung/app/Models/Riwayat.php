<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Riwayat extends Model
{
    protected $table = 'riwayat';

    protected $fillable = [
        'user_email', 'alamat', 'lat', 'lng', 'mdpl',
        'tanah', 'bangunan', 'kt', 'km', 'garasi',
        'sertifikat', 'listrik', 'furnishing', 'deskripsi',
        'harga', 'insight',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'mdpl' => 'integer',
        'tanah' => 'integer',
        'bangunan' => 'integer',
        'kt' => 'integer',
        'km' => 'integer',
        'garasi' => 'integer',
        'harga' => 'integer',
        'insight' => 'array',
    ];
}