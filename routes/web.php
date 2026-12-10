<?php

use App\Http\Controllers\Web\Admin\AuthController;
use App\Http\Controllers\Web\Admin\GedungPageController as AdminGedungPageController;
use App\Http\Controllers\Web\GedungPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Halaman publik dan admin (kerangka Blade). Data dimuat lewat /api/v1/*.
|
*/

Route::view('/', 'publik.home')->name('home');
Route::view('/gedung', 'publik.katalog')->name('gedung.index');
Route::view('/bandingkan', 'publik.bandingkan')->name('bandingkan');
Route::get('/gedung/{slug}', [GedungPageController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('gedung.show');

// ---------------------------------------------------------------- Admin (UC-07)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // Dashboard dibuat di Sprint 5 (S5-1). Sementara langsung ke kelola gedung.
    Route::redirect('/', '/admin/gedung')->name('beranda');

    Route::get('/gedung', [AdminGedungPageController::class, 'index'])->name('gedung.index');
    Route::get('/gedung/tambah', [AdminGedungPageController::class, 'create'])->name('gedung.create');
    Route::get('/gedung/{gedung}/edit', [AdminGedungPageController::class, 'edit'])
        ->whereNumber('gedung')
        ->name('gedung.edit');

    Route::view('/import', 'admin.import.index')->name('import');
    Route::view('/statistik', 'admin.statistik.index')->name('statistik');
    Route::view('/master', 'admin.master.index')->name('master');
});
