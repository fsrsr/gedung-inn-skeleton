<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\LayananTambahan;
use Database\Factories\LayananTambahanFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data DEMO untuk pengembangan. Tidak dipanggil oleh DatabaseSeeder.
 *
 *   php artisan db:seed --class=DemoGedungSeeder
 *
 * - 20 gedung bernama fiktif, sumber_id "demo:1" s.d. "demo:20".
 * - Dijalankan ulang: gedung demo lama dihapus permanen lalu dibuat ulang.
 * - Hapus semua data demo sebelum data asli: php artisan migrate:fresh --seed
 */
class DemoGedungSeeder extends Seeder
{
    public const JUMLAH = 20;

    public function run(): void
    {
        // Data master wajib ada (aman dijalankan ulang, admin tidak disentuh)
        if (JenisAcara::query()->doesntExist() || Kategori::query()->doesntExist()) {
            $this->call([
                KecamatanSeeder::class,
                KategoriSeeder::class,
                JenisAcaraSeeder::class,
                FasilitasSeeder::class,
            ]);
        }

        // Hasil sama di setiap laptop: seed faker factory, fake(), dan mt_rand
        $fakerFactory = app(Generator::class);
        $fakerFactory->seed(2026);
        $fakerFactory->unique(true); // reset daftar nama yang sudah terpakai
        fake()->seed(2026);
        mt_srand(2026);

        Storage::disk('public')->deleteDirectory('gedung/demo');

        DB::transaction(function () {
            Gedung::withTrashed()->where('sumber_id', 'like', 'demo:%')->forceDelete();

            $kategoriIds = Kategori::orderBy('id')->pluck('id')->all();
            $kecamatanIds = Kecamatan::orderBy('id')->pluck('id')->all();
            $jenisAcaraIds = JenisAcara::orderBy('id')->pluck('id')->all();
            $fasilitasIds = Fasilitas::orderBy('id')->pluck('id')->all();

            for ($i = 1; $i <= self::JUMLAH; $i++) {
                $factory = Gedung::factory();

                // Gedung ke-7 dan ke-14 harga by request; ke-6, 12, 18 draft; sisanya publish
                if ($i % 7 === 0) {
                    $factory = $factory->byRequest();
                }
                if ($i % 6 !== 0) {
                    $factory = $factory->publish();
                }

                /** @var Gedung $gedung */
                $gedung = $factory->create([
                    'kategori_id' => fake()->randomElement($kategoriIds),
                    'kecamatan_id' => fake()->randomElement($kecamatanIds),
                    'sumber_id' => "demo:{$i}",
                    'sumber_data' => null,
                ]);

                $gedung->jenisAcara()->sync(fake()->randomElements($jenisAcaraIds, fake()->numberBetween(2, 4)));
                $gedung->fasilitas()->sync(fake()->randomElements($fasilitasIds, fake()->numberBetween(3, 8)));

                $this->buatLayanan($gedung);
                $this->buatGambar($gedung);
            }
        });

        $this->command?->info(self::JUMLAH . ' gedung demo dibuat (sumber_id demo:*).');
        $this->command?->line('Jalankan "php artisan storage:link" supaya gambar demo tampil.');
    }

    /** BR-01: layanan per_jam hanya untuk gedung bersatuan jam / sesi. */
    private function buatLayanan(Gedung $gedung): void
    {
        $bolehPerJam = in_array($gedung->satuan_harga, ['jam', 'sesi'], true);

        $pilihan = collect(LayananTambahanFactory::CONTOH)
            ->filter(fn ($v) => $bolehPerJam || $v[0] !== 'per_jam')
            ->keys()
            ->shuffle()
            ->take(fake()->numberBetween(1, 4));

        foreach ($pilihan as $nama) {
            [$satuan, $min, $max] = LayananTambahanFactory::CONTOH[$nama];
            LayananTambahan::create([
                'gedung_id' => $gedung->id,
                'nama' => $nama,
                'harga' => (int) (round(fake()->numberBetween($min, $max) / 5_000) * 5_000),
                'satuan' => $satuan,
            ]);
        }
    }

    /** 4 gambar placeholder SVG per gedung (1 cover). */
    private function buatGambar(Gedung $gedung): void
    {
        $disk = Storage::disk('public');
        $warna = ['#1F4D3A', '#2F6B52', '#3E7D62', '#4F8F73'];

        for ($n = 0; $n < 4; $n++) {
            $path = "gedung/demo/{$gedung->slug}-{$n}.svg";
            $disk->put($path, $this->svg($gedung->nama, $warna[$n], $n + 1));

            GambarGedung::create([
                'gedung_id' => $gedung->id,
                'path' => $path,
                'caption' => "Foto contoh {$gedung->nama} " . ($n + 1),
                'urutan' => $n,
                'is_cover' => $n === 0,
            ]);
        }
    }

    private function svg(string $judul, string $warna, int $nomor): string
    {
        $judul = htmlspecialchars($judul, ENT_XML1);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500">
  <rect width="800" height="500" fill="{$warna}"/>
  <rect x="40" y="40" width="720" height="420" rx="24" fill="none" stroke="#F4F2EC" stroke-opacity=".35" stroke-width="4"/>
  <text x="400" y="240" font-family="Segoe UI, Arial, sans-serif" font-size="40" fill="#F4F2EC" text-anchor="middle">{$judul}</text>
  <text x="400" y="295" font-family="Segoe UI, Arial, sans-serif" font-size="22" fill="#E9B04A" text-anchor="middle">Foto contoh {$nomor} (data demo)</text>
</svg>
SVG;
    }
}
