<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TokenController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\Demo\PosController;
use App\Http\Controllers\Demo\BookingController;
use App\Http\Controllers\Demo\TokoOnlineController;
use App\Http\Controllers\Demo\BeritaController;
use App\Http\Controllers\Demo\KursusController;
use App\Http\Controllers\Demo\CompanyProfileController;
use App\Http\Controllers\Admin\KlienController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\KwitansiController;
use App\Http\Controllers\QrNatalController;
use App\Http\Controllers\QrNatalPicksController;
use App\Http\Controllers\QrNatalAdminToolsController;
use App\Http\Middleware\EnsureQrNatalAdmin;
use App\Http\Controllers\DrawController;
use App\Http\Middleware\EnsureDrawAuth;


Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/tentang-kami', [PageController::class, 'tentangKami'])->name('tentang-kami');
Route::get('/proses-kerja', [PageController::class, 'prosesKerja'])->name('proses-kerja');
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');
Route::get('/kebijakan-privasi', [PageController::class, 'kebijakanPrivasi'])->name('kebijakan-privasi');
Route::view('/hosting', 'hosting')->name('hosting');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', function () {
    return response("User-agent: *\nDisallow: /admin\nSitemap: " . route('sitemap') . "\n", 200)
        ->header('Content-Type', 'text/plain');
})->name('robots');

Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
Route::get('/produk/{slug}', [ProdukController::class, 'show'])->name('produk.show');
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('auth')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tokens', [TokenController::class, 'index'])->name('tokens');
        Route::post('/tokens', [TokenController::class, 'store'])->name('tokens.store');
        Route::delete('/tokens/{token}', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::resource('klien', KlienController::class)->except('show');

        Route::resource('invoice', InvoiceController::class);
        Route::get('/invoice/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoice.pdf');
        Route::post('/invoice/{invoice}/tandai-lunas', [InvoiceController::class, 'tandaiLunas'])->name('invoice.tandai-lunas');
        Route::post('/invoice/{invoice}/tandai-batal', [InvoiceController::class, 'tandaiBatal'])->name('invoice.tandai-batal');
 
        Route::resource('kwitansi', KwitansiController::class)->except('edit', 'update');
        Route::get('/kwitansi/{kwitansi}/pdf', [KwitansiController::class, 'pdf'])->name('kwitansi.pdf');
    });
});
Route::middleware('demo.session:pos')->prefix('demo/pos/app')->name('demo.pos.')->group(function () {
    Route::get('/{no}', [PosController::class, 'index'])->name('index')->where('no', '0[1-9]|1[0-2]');
});
Route::middleware('demo.session:booking')->prefix('demo/booking/app')->name('demo.booking.')->group(function () {
    Route::get('/', [BookingController::class, 'index'])->name('index');
});
Route::middleware('demo.session:toko-online')->prefix('demo/toko-online/app')->name('demo.toko-online.')->group(function () {
    Route::get('/{no}', [TokoOnlineController::class, 'index'])->name('index')->where('no', '0[1-9]|1[0-2]');
});
Route::middleware('demo.session:berita')->prefix('demo/berita/app')->name('demo.berita.')->group(function () {
    Route::get('/', [BeritaController::class, 'index'])->name('index');
});
Route::middleware('demo.session:kursus')->prefix('demo/kursus/app')->name('demo.kursus.')->group(function () {
    Route::get('/', [KursusController::class, 'index'])->name('index');
});
Route::middleware('demo.session:company-profile')->prefix('demo/company-profile/app')->name('demo.company-profile.')->group(function () {
    // {no} = nomor demo 01..15 (file: resources/views/demo/company-profile/demo-{no}.blade.php)
    Route::get('/{no}', [CompanyProfileController::class, 'index'])->name('index')->where('no', '0[1-9]|1[0-5]');
});
Route::get('/demo/{demoType}', [DemoController::class, 'showTokenForm'])->name('demo.token-form');
Route::post('/demo/{demoType}/verify', [DemoController::class, 'verify'])->name('demo.verify');
Route::get('/demo/{demoType}/session', [DemoController::class, 'sessionActive'])->name('demo.session');

Route::prefix('gereja/qrnatal')->name('qrnatal.')->controller(QrNatalController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/upload', 'upload')->name('upload');
    Route::post('/nama', 'setName')->name('name');
    Route::post('/upload', 'store')->name('store');
    Route::post('/reset', 'reset')->name('reset');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/pilihan', [QrNatalPicksController::class, 'page'])->name('picks');
    Route::post('/pilihan/data', [QrNatalPicksController::class, 'data'])->name('picks.data');
    Route::get('/pilihan/id', [QrNatalPicksController::class, 'ids'])->name('picks.ids');
    Route::post('/pilihan/zip', [QrNatalPicksController::class, 'zip'])->middleware('throttle:40,1')->name('picks.zip');
    Route::get('/file/{upload}/unduh', 'download')->name('download');
    Route::delete('/file/{upload}', 'destroy')->name('destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', 'admin')->name('index');
        Route::post('/login', 'adminLogin')->middleware('throttle:6,1')->name('login');

        Route::middleware(EnsureQrNatalAdmin::class)->group(function () {
            Route::post('/logout', 'adminLogout')->name('logout');
            Route::post('/hapus', 'adminDelete')->name('delete');
            Route::get('/zip', 'adminZip')->name('zip');
            Route::post('/upload', [QrNatalAdminToolsController::class, 'upload'])->name('upload');
            Route::post('/pengaturan', [QrNatalAdminToolsController::class, 'saveSettings'])->name('settings');
            Route::get('/hitung', [QrNatalAdminToolsController::class, 'count'])->name('count');
            Route::post('/hapus-massal', [QrNatalAdminToolsController::class, 'purge'])->name('purge');
        });
    });
});

Route::prefix('gereja/draw')->name('draw.')->controller(DrawController::class)->group(function () {
    // Layar (tanpa tombol) dan data status
    Route::get('/', 'display')->name('display');
    Route::get('/state', 'state')->name('state');
    Route::get('/manifest.webmanifest', 'manifest')->name('manifest');
    Route::get('/sw.js', 'serviceWorker')->name('sw');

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
        Route::post('/kontrol/diambil/{winner}', 'claim')->name('claim');
        Route::post('/kontrol/urungkan/{winner}', 'unclaim')->name('unclaim');
    });
});