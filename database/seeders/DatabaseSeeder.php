<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed
     * Hanya admin + data master. Gedung demo TIDAK ikut; jalankan manual:
     * php artisan db:seed --class=DemoGedungSeeder
     */
    public function run(): void
    {
        $this->call([
            KecamatanSeeder::class,
            KategoriSeeder::class,
            JenisAcaraSeeder::class,
            FasilitasSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
