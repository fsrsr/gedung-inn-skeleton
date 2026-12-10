<?php

use App\Http\Controllers\Api\V1\GedungController;
use App\Http\Controllers\Api\V1\MasterController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefix /api, grup middleware "api")
|--------------------------------------------------------------------------
|
| Endpoint publik v1: docs/04-API-SPEC.md. Throttle 60/menit dari limiter
| "api" di RouteServiceProvider (bawaan grup api).
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/gedung', [GedungController::class, 'index'])->name('gedung.index');
    Route::get('/master', [MasterController::class, 'index'])->name('master');
});
