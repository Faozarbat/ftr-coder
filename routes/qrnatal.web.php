<?php

// ---------------------------------------------------------------
// TEMPEL ISI FILE INI KE BAWAH routes/web.php
// ---------------------------------------------------------------

use App\Http\Controllers\QrNatalController;
use App\Http\Middleware\EnsureQrNatalAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('gereja/qrnatal')->name('qrnatal.')->controller(QrNatalController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/upload', 'upload')->name('upload');
    Route::post('/nama', 'setName')->name('name');
    Route::post('/upload', 'store')->name('store');
    Route::post('/reset', 'reset')->name('reset');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/file/{upload}/unduh', 'download')->name('download');
    Route::delete('/file/{upload}', 'destroy')->name('destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', 'admin')->name('index');
        Route::post('/login', 'adminLogin')->middleware('throttle:6,1')->name('login');

        Route::middleware(EnsureQrNatalAdmin::class)->group(function () {
            Route::post('/logout', 'adminLogout')->name('logout');
            Route::post('/hapus', 'adminDelete')->name('delete');
            Route::get('/zip', 'adminZip')->name('zip');
        });
    });
});
