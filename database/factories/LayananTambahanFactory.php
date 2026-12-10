<?php

namespace Database\Factories;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LayananTambahan>
 */
class LayananTambahanFactory extends Factory
{
    protected $model = LayananTambahan::class;

    /** nama => [satuan, harga min, harga max] */
    public const CONTOH = [
        'Sound system' => ['per_acara', 1_000_000, 4_000_000],
        'Dekorasi pelaminan' => ['per_acara', 3_000_000, 15_000_000],
        'Lighting panggung' => ['per_acara', 1_000_000, 5_000_000],
        'Operator multimedia' => ['per_jam', 100_000, 300_000],
        'Petugas kebersihan tambahan' => ['per_jam', 50_000, 150_000],
        'Catering prasmanan' => ['per_orang', 35_000, 120_000],
        'Snack box' => ['per_orang', 15_000, 40_000],
        'Kursi tambahan' => ['per_unit', 5_000, 20_000],
        'Meja bundar' => ['per_unit', 25_000, 75_000],
    ];

    public function definition(): array
    {
        $nama = $this->faker->randomElement(array_keys(self::CONTOH));
        [$satuan, $min, $max] = self::CONTOH[$nama];

        return [
            'gedung_id' => Gedung::factory(),
            'nama' => $nama,
            'harga' => (int) (round($this->faker->numberBetween($min, $max) / 5_000) * 5_000),
            'satuan' => $satuan,
        ];
    }
}
