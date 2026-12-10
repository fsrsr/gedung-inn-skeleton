<?php

namespace App\Http\Resources;

use App\Models\Gedung;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Item daftar gedung (kartu katalog, FR-01).
 * Relasi yang dipakai wajib di-eager load: kategori, kecamatan, cover, withCount gambar.
 *
 * @mixin Gedung
 */
class GedungResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'slug' => $this->slug,
            'url' => url('/gedung/' . $this->slug),
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'nama' => $this->kategori->nama,
                'slug' => $this->kategori->slug,
            ]),
            'kecamatan' => $this->whenLoaded('kecamatan', fn () => [
                'id' => $this->kecamatan->id,
                'nama' => $this->kecamatan->nama,
            ]),
            'kapasitas_min' => $this->kapasitas_min,
            'kapasitas_max' => $this->kapasitas_max,
            'harga_mulai' => $this->harga_mulai,
            'satuan_harga' => $this->satuan_harga,
            'durasi_sesi_jam' => $this->durasi_sesi_jam,
            'durasi_minimal' => $this->durasi_minimal,
            'keterangan_sewa' => $this->keteranganSewa(),
            'cover_url' => $this->whenLoaded('cover', fn () => $this->cover
                ? Storage::disk('public')->url($this->cover->path)
                : null),
            'jumlah_foto' => $this->whenCounted('gambar'),
        ];
    }

    /** Contoh: "Minimal 4 jam", "1 sesi = 6 jam", "Minimal 2 hari". */
    protected function keteranganSewa(): ?string
    {
        if ($this->harga_mulai === null) {
            return null;
        }

        $minimal = (int) $this->durasi_minimal;

        return match ($this->satuan_harga) {
            'sesi' => $minimal > 1
                ? "Minimal {$minimal} sesi" . ($this->durasi_sesi_jam ? " ({$this->durasi_sesi_jam} jam/sesi)" : '')
                : ($this->durasi_sesi_jam ? "1 sesi = {$this->durasi_sesi_jam} jam" : null),
            'jam', 'hari' => $minimal > 1 ? "Minimal {$minimal} {$this->satuan_harga}" : null,
            default => null,
        };
    }
}
