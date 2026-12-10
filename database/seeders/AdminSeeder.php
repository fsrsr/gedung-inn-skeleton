<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Membuat (atau memperbarui) akun admin dari .env.
     * Kredensial tidak pernah ditulis di kode.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email)) {
            throw new RuntimeException(
                'ADMIN_EMAIL di .env belum diisi. Isi ADMIN_EMAIL lalu jalankan ulang: php artisan db:seed'
            );
        }

        if (blank($password)) {
            throw new RuntimeException(
                'ADMIN_PASSWORD di .env belum diisi. Isi ADMIN_PASSWORD di file .env lokal Anda '
                . '(jangan di-commit), lalu jalankan ulang: php artisan db:seed'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('admin.name') ?: 'Admin Gedung Inn',
                'password' => $password, // di-hash otomatis oleh cast 'hashed' (bcrypt)
            ],
        );
    }
}
