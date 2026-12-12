<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\GambarController as AdminGambarController;
use App\Http\Controllers\Api\V1\Admin\GedungController as AdminGedungController;
use App\Http\Controllers\Api\V1\Admin\ImportController as AdminImportController;
use App\Http\Controllers\Api\V1\Admin\StatistikKlikController as AdminStatistikKlikController;
use App\Http\Controllers\Api\V1\Admin\LayananController as AdminLayananController;
use App\Http\Controllers\Api\V1\Admin\MasterController as AdminMasterController;
use App\Services\MasterAdminService;
use App\Http\Controllers\Api\V1\BandingkanController;
use App\Http\Controllers\Api\V1\EstimasiController;
use App\Http\Controllers\Api\V1\GedungController;
use App\Http\Controllers\Api\V1\KlikController;
use App\Http\Controllers\Api\V1\MasterController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefix /api, grup middleware "api")
|--------------------------------------------------------------------------
|
| Endpoint v1: docs/04-API-SPEC.md. Throttle 60/menit dari limiter
| "api" di RouteServiceProvider (bawaan grup api).
|
| Admin: auth:sanctum mode stateful (cookie session dari form login web).
| Tanpa login -> 401 JSON (TC-54).
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/gedung', [GedungController::class, 'index'])->name('gedung.index');
    Route::get('/gedung/{slug}', [GedungController::class, 'show'])->name('gedung.show');
    Route::get('/master', [MasterController::class, 'index'])->name('master');
    Route::get('/bandingkan', [BandingkanController::class, 'index'])->name('bandingkan');
    Route::post('/estimasi', [EstimasiController::class, 'store'])
        ->middleware('throttle:estimasi')
        ->name('estimasi');
    Route::post('/klik', [KlikController::class, 'store'])
        ->middleware('throttle:klik')
        ->name('klik');

    Route::middleware('auth:sanctum')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/gedung', [AdminGedungController::class, 'index'])->name('gedung.index');
        Route::post('/gedung', [AdminGedungController::class, 'store'])->name('gedung.store');
        Route::get('/gedung/{gedung}', [AdminGedungController::class, 'show'])->name('gedung.show');
        Route::put('/gedung/{gedung}', [AdminGedungController::class, 'update'])->name('gedung.update');
        Route::delete('/gedung/{gedung}', [AdminGedungController::class, 'destroy'])->name('gedung.destroy');
        Route::patch('/gedung/{gedung}/verifikasi', [AdminGedungController::class, 'verifikasi'])->name('gedung.verifikasi');

        Route::post('/gedung/{gedung}/gambar', [AdminGambarController::class, 'store'])->name('gambar.store');
        Route::patch('/gambar/{gambar}', [AdminGambarController::class, 'update'])->name('gambar.update');
        Route::delete('/gambar/{gambar}', [AdminGambarController::class, 'destroy'])->name('gambar.destroy');

        Route::post('/gedung/{gedung}/layanan', [AdminLayananController::class, 'store'])->name('layanan.store');
        Route::put('/layanan/{layanan}', [AdminLayananController::class, 'update'])->name('layanan.update');
        Route::delete('/layanan/{layanan}', [AdminLayananController::class, 'destroy'])->name('layanan.destroy');

        Route::get('/import/template', [AdminImportController::class, 'template'])->name('import.template');
        Route::post('/import', [AdminImportController::class, 'store'])->name('import.store');

        Route::get('/statistik-klik', [AdminStatistikKlikController::class, 'index'])->name('statistik-klik');

        // Master (UC-11): kategori, jenis-acara, fasilitas. Kecamatan tetap.
        $jenisMaster = array_keys(MasterAdminService::JENIS);
        Route::get('/{jenis}', [AdminMasterController::class, 'index'])->whereIn('jenis', $jenisMaster)->name('master.index');
        Route::post('/{jenis}', [AdminMasterController::class, 'store'])->whereIn('jenis', $jenisMaster)->name('master.store');
        Route::put('/{jenis}/{id}', [AdminMasterController::class, 'update'])->whereIn('jenis', $jenisMaster)->whereNumber('id')->name('master.update');
        Route::delete('/{jenis}/{id}', [AdminMasterController::class, 'destroy'])->whereIn('jenis', $jenisMaster)->whereNumber('id')->name('master.destroy');
    });
});
