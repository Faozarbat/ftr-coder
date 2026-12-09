<?php

// ---------------------------------------------------------------
// TEMPEL ISI FILE INI KE BAWAH routes/web.php
// (kalau "use ...Route;" sudah ada di web.php, jangan ditulis dua kali)
// ---------------------------------------------------------------

use App\Http\Controllers\DrawController;
use App\Http\Middleware\EnsureDrawAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('gereja/draw')->name('draw.')->controller(DrawController::class)->group(function () {
    // Layar (tanpa tombol) dan data status
    Route::get('/', 'display')->name('display');
    Route::get('/state', 'state')->name('state');

    // Login
    Route::get('/masuk', 'loginForm')->name('login');
    Route::post('/masuk', 'login')->middleware('throttle:6,1')->name('login.post');

    Route::middleware(EnsureDrawAuth::class)->group(function () {
        Route::post('/keluar', 'logout')->name('logout');

        // Tablet
        Route::get('/kontrol', 'control')->name('control');
        Route::post('/kontrol/sesi', 'setSession')->name('session');
        Route::post('/kontrol/play', 'play')->name('play');
        Route::post('/kontrol/stop', 'stop')->name('stop');
        Route::post('/kontrol/tidak-hadir/{winner}', 'void')->name('void');

        // Admin
        Route::get('/admin', 'admin')->name('admin');
        Route::post('/admin/pengaturan', 'saveSettings')->name('settings');
        Route::post('/admin/reset', 'reset')->name('reset');
        Route::post('/admin/batal-putar', 'cancelRoll')->name('cancel');
    });
});
