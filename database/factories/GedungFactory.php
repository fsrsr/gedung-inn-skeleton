<?php

namespace Database\Factories;

use App\Models\Gedung;
use App\Models\Kategori;
use App\Models\Kecamatan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Gedung dummy dengan NAMA FIKTIF ("Gedung Contoh Melati", dst).
 * Jangan dipakai untuk nama gedung asli.
 *
 * Kontak juga fiktif dan aman:
 * - WA 62800xxxxxxx (prefix 0800 bukan nomor seluler)
 * - URL memakai domain cadangan *.example.com (RFC 2606)
 *
 * @extends Factory<Gedung>
 */
class GedungFactory extends Factory
{
    protected $model = Gedung::class;

    public const AWALAN = ['Gedung', 'Aula', 'Balai', 'Graha', 'Wisma', 'Hall'];

    public const NAMA = [
        'Melati', 'Harmoni', 'Kenanga', 'Cempaka', 'Anggrek', 'Flamboyan', 'Teratai',
        'Seroja', 'Mawar', 'Dahlia', 'Kemuning', 'Asoka', 'Bougenville', 'Lavender',
        'Sakura', 'Edelweis', 'Nusantara', 'Pelangi', 'Sentosa', 'Cahaya', 'Mentari',
        'Purnama', 'Bentang', 'Sejahtera', 'Lestari', 'Permata', 'Kirana', 'Arunika',
    ];

    public function definition(): array
    {
        $nama = $this->faker->unique()->randomElement(self::semuaNama());
        $slug = Str::slug($nama);

        $satuan = $this->faker->randomElement(Gedung::SATUAN_HARGA);
        $kapasitasMax = $this->faker->numberBetween(5, 120) * 10;

        return [
            'kategori_id' => fn () => Kategori::query()->inRandomOrder()->value('id')
                ?? Kategori::create(['nama' => 'Gedung Serbaguna', 'slug' => 'gedung-serbaguna'])->id,
            'kecamatan_id' => fn () => Kecamatan::query()->inRandomOrder()->value('id')
                ?? Kecamatan::create(['nama' => 'Coblong'])->id,

            'nama' => $nama,
            'alamat' => 'Jl. ' . $this->faker->streetName() . ' No. ' . $this->faker->numberBetween(1, 200) . ', Bandung',
            'latitude' => $this->faker->randomFloat(7, -6.97, -6.86),
            'longitude' => $this->faker->randomFloat(7, 107.55, 107.72),

            'kapasitas_min' => (int) ($kapasitasMax / $this->faker->randomElement([2, 4, 5])),
            'kapasitas_max' => $kapasitasMax,

            ...$this->hargaUntuk($satuan),

            'deskripsi' => "{$nama} adalah gedung fiktif untuk data demo Gedung Inn. "
                . $this->faker->sentence(12),

            'kontak_nama' => $this->faker->firstName(),
            'kontak_wa' => '62800' . $this->faker->numerify('#######'),
            'kontak_telepon' => $this->faker->boolean(60) ? '622200' . $this->faker->numerify('#####') : null,
            'url_booking' => $this->faker->boolean(30) ? "https://{$slug}.example.com/booking" : null,
            'url_website' => $this->faker->boolean(60) ? "https://{$slug}.example.com" : null,
            'instagram' => $this->faker->boolean(50) ? str_replace('-', '', $slug) : null,

            'sumber_data' => null,
            'sumber_id' => null,
            'terakhir_diverifikasi' => $this->faker->dateTimeBetween('-150 days', 'now')->format('Y-m-d'),
            'status' => 'draft',
        ];
    }

    /** Semua kombinasi "{Awalan} Contoh {Nama}" (6 x 28 = 168 nama fiktif). */
    public static function semuaNama(): array
    {
        $hasil = [];
        foreach (self::AWALAN as $awalan) {
            foreach (self::NAMA as $nama) {
                $hasil[] = "{$awalan} Contoh {$nama}";
            }
        }

        return $hasil;
    }

    /** Harga, durasi sesi, dan durasi minimal yang konsisten dengan satuan. */
    private function hargaUntuk(string $satuan): array
    {
        return match ($satuan) {
            'jam' => [
                'satuan_harga' => 'jam',
                'harga_mulai' => $this->faker->numberBetween(3, 25) * 100_000,
                'durasi_sesi_jam' => null,
                'durasi_minimal' => $this->faker->numberBetween(2, 6),
            ],
            'sesi' => [
                'satuan_harga' => 'sesi',
                'harga_mulai' => $this->faker->numberBetween(5, 40) * 500_000,
                'durasi_sesi_jam' => $this->faker->randomElement([4, 5, 6, 8]),
                'durasi_minimal' => 1,
            ],
            'hari' => [
                'satuan_harga' => 'hari',
                'harga_mulai' => $this->faker->numberBetween(4, 50) * 500_000,
                'durasi_sesi_jam' => null,
                'durasi_minimal' => 1,
            ],
            'paket' => [
                'satuan_harga' => 'paket',
                'harga_mulai' => $this->faker->numberBetween(20, 150) * 1_000_000,
                'durasi_sesi_jam' => null,
                'durasi_minimal' => 1,
            ],
        };
    }

    public function publish(): static
    {
        return $this->state(fn () => ['status' => 'publish']);
    }

    /** Harga by request (harga_mulai NULL). */
    public function byRequest(): static
    {
        return $this->state(fn () => [
            'harga_mulai' => null,
            'satuan_harga' => null,
            'durasi_sesi_jam' => null,
            'durasi_minimal' => 1,
        ]);
    }

    public function satuan(string $satuan): static
    {
        return $this->state(fn () => $this->hargaUntuk($satuan));
    }
}
