<?php

namespace App\Http\Resources;

use App\Models\Gedung;
use App\Services\KanalKontakService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Detail gedung (FR-06, FR-12). Perluasan item katalog.
 * Relasi wajib di-eager load: kategori, kecamatan, gambar, fasilitas, jenisAcara, layananTambahan.
 *
 * @mixin Gedung
 */
class GedungDetailResource extends GedungResource
{
    public function toArray(Request $request): array
    {
        $dasar = parent::toArray($request);
        unset($dasar['cover_url'], $dasar['jumlah_foto']);

        return $dasar + [
            'alamat' => $this->alamat,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'deskripsi' => $this->deskripsi,
            'kontak_nama' => $this->kontak_nama,
            'gambar' => $this->gambar->map(fn ($g) => [
                'id' => $g->id,
                'url' => Storage::disk('public')->url($g->path),
                'caption' => $g->caption,
                'is_cover' => $g->is_cover,
            ])->all(),
            'fasilitas' => $this->fasilitas->sortBy('nama')->map(fn ($f) => [
                'id' => $f->id,
                'nama' => $f->nama,
                'ikon' => $f->ikon,
                'keterangan' => $f->pivot->keterangan,
            ])->values()->all(),
            'jenis_acara' => $this->jenisAcara->sortBy('nama')->map(fn ($j) => [
                'nama' => $j->nama,
                'slug' => $j->slug,
            ])->values()->all(),
            'layanan_tambahan' => $this->layananTambahan->sortBy('nama')->map(fn ($l) => [
                'id' => $l->id,
                'nama' => $l->nama,
                'harga' => $l->harga,
                'satuan' => $l->satuan,
            ])->values()->all(),
            'kontak' => app(KanalKontakService::class)->susun($this->resource),
            'sumber_data' => $this->sumber_data,
            'sumber_label' => $this->labelSumber(),
            'terakhir_diverifikasi' => $this->terakhir_diverifikasi?->format('Y-m-d'),
        ];
    }

    /** "OpenStreetMap" untuk URL osm.org, selain itu nama domain ("contohhall.id"). */
    private function labelSumber(): ?string
    {
        if (blank($this->sumber_data)) {
            return null;
        }

        $host = (string) parse_url($this->sumber_data, PHP_URL_HOST);
        $host = preg_replace('/^www\./i', '', $host);

        if (preg_match('/(^|\.)(openstreetmap\.org|osm\.org)$/i', $host)) {
            return 'OpenStreetMap';
        }

        return $host !== '' ? $host : null;
    }
}
