<?php

use App\Http\Controllers\PageController as P;
use App\Http\Middleware\DummyAuth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\PrediksiController;
use App\Http\Controllers\LokasiController;

// Halaman publik
Route::get('/', [P::class, 'home'])->name('home');

Route::get('/cek-env', fn () => response()->json([
    'url_dari_config'  => config('services.model_api.url'),
    'url_dari_getenv'  => getenv('MODEL_API_URL') ?: null,
    'key_terisi'       => filled(config('services.model_api.key')),
    'config_di_cache'  => app()->configurationIsCached(),
    'app_env'          => app()->environment(),
]));
// Hanya tamu (user login akan dialihkan ke Beranda)
    Route::middleware(DummyAuth::class . ':guest')->group(function () {
    Route::get('/login', [P::class, 'loginForm'])->name('login');
    Route::post('/login', [P::class, 'loginStore'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [P::class, 'registerForm'])->name('register');
    Route::post('/register', [P::class, 'registerStore'])->name('register.store');
    Route::get('/lupa-password', [P::class, 'forgotForm'])->name('forgot');
    Route::post('/lupa-password/selesai', [P::class, 'forgotDone'])->name('forgot.done');
});

// Hanya user login (tamu dialihkan ke Login)
    Route::middleware(DummyAuth::class . ':auth')->group(function () {
    Route::get('/prediksi', [P::class, 'predictForm'])->name('predict');
    Route::post('/prediksi', [P::class, 'predictStore'])->name('predict.store');
    Route::get('/hasil/{id}', [P::class, 'result'])->name('result');
    Route::get('/riwayat', [P::class, 'history'])->name('history');
    Route::delete('/riwayat/{id}', [P::class, 'historyDestroy'])->name('history.destroy');
    Route::get('/peta', [P::class, 'map'])->name('map');
    Route::get('/profil', [P::class, 'profile'])->name('profile');
    Route::put('/profil', [P::class, 'profileUpdate'])->name('profile.update');
    Route::delete('/profil', [P::class, 'profileDestroy'])->name('profile.destroy');
    Route::post('/logout', [P::class, 'logout'])->name('logout');

    // Endpoint data (dipanggil dari JavaScript)
    Route::get('/api/geocode', [GeocodeController::class, 'search'])->middleware('throttle:20,1')->name('api.geocode');
    Route::get('/api/peta', [PetaController::class, 'data'])->name('api.peta');
    Route::get('/api/peta/cari', [PetaController::class, 'cari'])->middleware('throttle:30,1')->name('api.peta.cari');
    Route::get('/api/reverse', [LokasiController::class, 'reverse'])->middleware('throttle:30,1')->name('api.reverse');
    Route::get('/api/elevation', [LokasiController::class, 'elevation'])->middleware('throttle:30,1')->name('api.elevation');

});
