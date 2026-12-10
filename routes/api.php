<?php

use App\Http\Controllers\Api\V1\Admin\GambarController as AdminGambarController;
use App\Http\Controllers\Api\V1\Admin\GedungController as AdminGedungController;
use App\Http\Controllers\Api\V1\GedungController;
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

    Route::middleware('auth:sanctum')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/gedung', [AdminGedungController::class, 'index'])->name('gedung.index');
        Route::post('/gedung', [AdminGedungController::class, 'store'])->name('gedung.store');
        Route::get('/gedung/{gedung}', [AdminGedungController::class, 'show'])->name('gedung.show');
        Route::put('/gedung/{gedung}', [AdminGedungController::class, 'update'])->name('gedung.update');
        Route::delete('/gedung/{gedung}', [AdminGedungController::class, 'destroy'])->name('gedung.destroy');
        Route::patch('/gedung/{gedung}/verifikasi', [AdminGedungController::class, 'verifikasi'])->name('gedung.verifikasi');

        Route::post('/gedung/{gedung}/gambar', [AdminGambarController::class, 'store'])->name('gambar.store');
        Route::patch('/gambar/{gambar}', [AdminGambarController::class, 'update'])->name('gambar.update');
        Route::delete('/gambar/{gambar}', [AdminGambarController::class, 'destroy'])->name('gambar.destroy');
    });
});
