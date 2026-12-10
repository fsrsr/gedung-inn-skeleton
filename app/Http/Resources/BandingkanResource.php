<?php

namespace App\Http\Resources;

use App\Models\Gedung;
use App\Services\KanalKontakService;
use Illuminate\Http\Request;

/**
 * Satu kolom tabel bandingkan (FR-08). Perluasan item katalog.
 * Relasi wajib di-eager load: kategori, kecamatan, cover, fasilitas, jenisAcara, layananTambahan.
 *
 * @mixin Gedung
 */
class BandingkanResource extends GedungResource
{
    public function toArray(Request $request): array
    {
        $kontak = app(KanalKontakService::class)->susun($this->resource);

        return parent::toArray($request) + [
            'harga_minimal_sewa' => $this->hargaMinimalSewa(),
            'fasilitas' => $this->fasilitas->pluck('id')->sort()->values()->all(),
            'jenis_acara' => $this->jenisAcara->sortBy('nama')->pluck('nama')->values()->all(),
            'layanan_tambahan' => $this->layananTambahan->sortBy('nama')->map(fn ($l) => [
                'nama' => $l->nama,
                'harga' => $l->harga,
                'satuan' => $l->satuan,
            ])->values()->all(),
            'kontak' => $kontak,
            // Kanal yang tersedia, urutan BR-02 (untuk baris "Kanal kontak").
            'kanal_tersedia' => array_values(array_filter(array_merge(
                [$kontak['utama']['kanal'] ?? null],
                array_column($kontak['sekunder'], 'kanal'),
            ))),
        ];
    }
}
