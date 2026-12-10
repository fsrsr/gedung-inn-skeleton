<?php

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
