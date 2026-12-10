<?php

/*
|--------------------------------------------------------------------------
| Akun admin awal
|--------------------------------------------------------------------------
|
| Dibaca oleh Database\Seeders\AdminSeeder. Nilai diambil dari .env dan
| tidak pernah ditulis di kode. ADMIN_PASSWORD wajib diisi sendiri oleh
| tim di .env lokal masing-masing.
|
*/

return [
    'name' => env('ADMIN_NAME', 'Admin Gedung Inn'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
];
