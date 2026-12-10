<?php

namespace App\Services;

use App\Models\Gedung;
use Illuminate\Support\Collection;

/**
 * Sorotan nilai terbaik di tabel bandingkan (FR-08, BR-05).
 *
 * - Harga minimal sewa terendah: hanya dibandingkan antar gedung dengan satuan yang sama
 *   (minimal 2 gedung dalam satuan itu). Gedung "by request" tidak ikut.
 * - Kapasitas maksimal terbesar.
 * - Jumlah fasilitas terbanyak.
 * Nilai seri disorot semua. Jika semua gedung bernilai sama, tidak ada yang disorot
 * (tidak ada yang "lebih baik").
 */
class BandingkanService
{
    public const MAKS = 3;

    /**
     * @param  Collection<int, Gedung>  $gedung  relasi fasilitas sudah di-load (atau fasilitas_count)
     * @return array{harga_minimal_sewa: array<int,int>, kapasitas: array<int,int>, fasilitas: array<int,int>}
     */
    public function sorotan(Collection $gedung): array
    {
        $harga = [];
        foreach ($gedung->filter(fn (Gedung $g) => $g->punyaHarga())->groupBy('satuan_harga') as $kelompok) {
            $harga = array_merge($harga, $this->terbaik(
                $kelompok->mapWithKeys(fn (Gedung $g) => [$g->id => $g->hargaMinimalSewa()]),
                terkecil: true,
            ));
        }

        return [
            'harga_minimal_sewa' => $harga,
            'kapasitas' => $this->terbaik($gedung->mapWithKeys(fn (Gedung $g) => [$g->id => (int) $g->kapasitas_max])),
            'fasilitas' => $this->terbaik($gedung->mapWithKeys(fn (Gedung $g) => [
                $g->id => $g->fasilitas_count ?? $g->fasilitas->count(),
            ])),
        ];
    }

    /**
     * @param  Collection<int, int>  $nilai  id gedung => nilai
     * @return array<int, int> id gedung terbaik
     */
    private function terbaik(Collection $nilai, bool $terkecil = false): array
    {
        if ($nilai->count() < 2 || $nilai->unique()->count() === 1) {
            return [];
        }

        $target = $terkecil ? $nilai->min() : $nilai->max();

        return $nilai->filter(fn ($v) => $v === $target)->keys()->values()->all();
    }
}
