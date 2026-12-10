<?php

namespace Database\Factories;

use App\Models\GambarGedung;
use App\Models\Gedung;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Path relatif ke disk "public" (storage/app/public).
 *
 * @extends Factory<GambarGedung>
 */
class GambarGedungFactory extends Factory
{
    protected $model = GambarGedung::class;

    public function definition(): array
    {
        return [
            'gedung_id' => Gedung::factory(),
            'path' => 'gedung/demo/placeholder.svg',
            'caption' => null,
            'urutan' => 0,
            'is_cover' => false,
        ];
    }

    public function cover(): static
    {
        return $this->state(fn () => ['is_cover' => true, 'urutan' => 0]);
    }
}
