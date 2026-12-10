<?php

namespace Database\Seeders;

use App\Models\Gedung;
use App\Models\KlikKontak;
use App\Services\KanalKontakService;
use Database\Factories\KlikKontakFactory;
use Illuminate\Database\Seeder;

/**
 * Data DEMO klik kontak supaya halaman statistik terisi (docs/03-ERD.md bagian 3, S4-6).
 * Tidak dipanggil oleh DatabaseSeeder:
 *
 *   php artisan db:seed --class=DemoKlikSeeder
 *
 * - 300 klik acak dalam 30 hari terakhir, hanya ke gedung publish dan kanal yang dimiliki gedung.
 * - Tidak berjalan kalau tabel klik_kontak sudah berisi (klik asli tidak tercampur data demo).
 * - WAJIB dihapus sebelum hosting publik: DELETE FROM klik_kontak; (atau migrate:fresh --seed).
 */
class DemoKlikSeeder extends Seeder
{
    public const JUMLAH = 300;

    public function run(KanalKontakService $kanal): void
    {
        if (KlikKontak::query()->exists()) {
            $this->command?->warn('Tabel klik_kontak sudah berisi data. Demo klik tidak ditambahkan.');

            return;
        }

        $gedung = Gedung::publish()->get();
        if ($gedung->isEmpty()) {
            $this->command?->warn('Belum ada gedung publish. Jalankan DemoGedungSeeder atau import dulu.');

            return;
        }

        $factory = KlikKontakFactory::new();
        $faker = fake();
        $baris = [];

        for ($i = 0; $i < self::JUMLAH; $i++) {
            // Sebagian gedung lebih populer: gedung awal di daftar lebih sering terpilih.
            $g = $gedung[min($gedung->count() - 1, (int) floor($gedung->count() * ($faker->randomFloat(4, 0, 1) ** 1.6)))];
            $tersedia = $kanal->tersedia($g);
            if (! $tersedia) {
                continue;
            }
            $baris[] = [
                'gedung_id' => $g->id,
                'kanal' => $factory->kanalAcak($tersedia),
                'dengan_estimasi' => $faker->boolean(35),
                'created_at' => $faker->dateTimeBetween('-29 days', 'now'),
            ];
        }

        foreach (array_chunk($baris, 100) as $potong) {
            KlikKontak::insert($potong);
        }

        $this->command?->info(count($baris) . ' klik demo dibuat untuk ' . $gedung->count() . ' gedung publish.');
    }
}
