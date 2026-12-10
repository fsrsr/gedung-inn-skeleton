<?php

namespace Database\Factories;

use App\Models\Gedung;
use App\Models\KlikKontak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Klik tombol kontak untuk data demo statistik (S4-6) dan test.
 *
 * @extends Factory<KlikKontak>
 */
class KlikKontakFactory extends Factory
{
    protected $model = KlikKontak::class;

    /** Bobot kanal kira-kira mengikuti contoh docs/04-API-SPEC.md (WhatsApp paling sering). */
    public const BOBOT_KANAL = ['whatsapp' => 60, 'booking' => 20, 'website' => 12, 'telepon' => 5, 'instagram' => 3];

    public function definition(): array
    {
        return [
            'gedung_id' => Gedung::factory(),
            'kanal' => $this->kanalAcak(array_keys(self::BOBOT_KANAL)),
            'dengan_estimasi' => $this->faker->boolean(35),
            'created_at' => $this->faker->dateTimeBetween('-29 days', 'now'),
        ];
    }

    /** Pilih kanal acak berbobot dari kanal yang tersedia. */
    public function kanalAcak(array $tersedia): string
    {
        $bobot = array_intersect_key(self::BOBOT_KANAL, array_flip($tersedia));
        $angka = $this->faker->numberBetween(1, max(1, array_sum($bobot)));
        foreach ($bobot as $kanal => $b) {
            $angka -= $b;
            if ($angka <= 0) {
                return $kanal;
            }
        }

        return array_key_first($bobot) ?? 'whatsapp';
    }

    public function kanal(string $kanal): static
    {
        return $this->state(['kanal' => $kanal]);
    }

    public function denganEstimasi(bool $ya = true): static
    {
        return $this->state(['dengan_estimasi' => $ya]);
    }

    public function pada(\DateTimeInterface|string $waktu): static
    {
        return $this->state(['created_at' => $waktu]);
    }
}
