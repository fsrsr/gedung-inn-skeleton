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

    /**
     * Titik pusat [latitude, longitude] untuk 30 kecamatan di Kota Bandung.
     * Dipakai agar koordinat gedung demo sesuai dengan kecamatannya.
     */
    public const KOORDINAT_KECAMATAN = [
        'Andir' => [-6.9125, 107.5815],
        'Antapani' => [-6.9155, 107.6615],
        'Arcamanik' => [-6.9175, 107.6765],
        'Astanaanyar' => [-6.9295, 107.6015],
        'Babakan Ciparay' => [-6.9405, 107.5755],
        'Bandung Kidul' => [-6.9565, 107.6285],
        'Bandung Kulon' => [-6.9235, 107.5655],
        'Bandung Wetan' => [-6.9025, 107.6195],
        'Batununggal' => [-6.9265, 107.6375],
        'Bojongloa Kaler' => [-6.9295, 107.5885],
        'Bojongloa Kidul' => [-6.9475, 107.5965],
        'Buahbatu' => [-6.9515, 107.6565],
        'Cibeunying Kaler' => [-6.8905, 107.6305],
        'Cibeunying Kidul' => [-6.9015, 107.6435],
        'Cibiru' => [-6.9255, 107.7175],
        'Cicendo' => [-6.9075, 107.5915],
        'Cidadap' => [-6.8675, 107.6055],
        'Cinambo' => [-6.9315, 107.6945],
        'Coblong' => [-6.8895, 107.6135],
        'Gedebage' => [-6.9495, 107.6965],
        'Kiaracondong' => [-6.9225, 107.6495],
        'Lengkong' => [-6.9305, 107.6215],
        'Mandalajati' => [-6.9035, 107.6695],
        'Panyileukan' => [-6.9355, 107.7095],
        'Rancasari' => [-6.9535, 107.6745],
        'Regol' => [-6.9375, 107.6115],
        'Sukajadi' => [-6.8905, 107.5935],
        'Sukasari' => [-6.8685, 107.5895],
        'Sumur Bandung' => [-6.9155, 107.6125],
        'Ujungberung' => [-6.9125, 107.7025],
    ];

    /** Offset maksimal (~440 m) dari titik pusat kecamatan agar pin tetap di wilayah kecamatan. */
    private const JITTER_KOORDINAT = 0.004;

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
            'alamat' => function (array $attributes) {
                $kecamatan = $this->namaKecamatan($attributes['kecamatan_id'] ?? null);
                $bagianKecamatan = $kecamatan ? ", Kec. {$kecamatan}" : '';

                return 'Jl. ' . $this->faker->streetName() . ' No. ' . $this->faker->numberBetween(1, 200) . "{$bagianKecamatan}, Bandung";
            },
            'latitude' => function (array $attributes) {
                [$lat] = $this->pusatKecamatan($attributes['kecamatan_id'] ?? null);

                return $this->faker->randomFloat(7, $lat - self::JITTER_KOORDINAT, $lat + self::JITTER_KOORDINAT);
            },
            'longitude' => function (array $attributes) {
                [, $lng] = $this->pusatKecamatan($attributes['kecamatan_id'] ?? null);

                return $this->faker->randomFloat(7, $lng - self::JITTER_KOORDINAT, $lng + self::JITTER_KOORDINAT);
            },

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

    private function namaKecamatan(mixed $kecamatanId): ?string
    {
        if (! is_numeric($kecamatanId)) {
            return null;
        }

        return Kecamatan::whereKey((int) $kecamatanId)->value('nama');
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function pusatKecamatan(mixed $kecamatanId): array
    {
        $nama = $this->namaKecamatan($kecamatanId);

        if ($nama !== null && isset(self::KOORDINAT_KECAMATAN[$nama])) {
            return self::KOORDINAT_KECAMATAN[$nama];
        }

        // Fallback pusat Kota Bandung jika kecamatan belum terdaftar di peta koordinat
        return [-6.9175, 107.6191];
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
