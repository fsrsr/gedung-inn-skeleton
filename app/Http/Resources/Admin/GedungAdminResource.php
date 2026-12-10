<?php

namespace App\Http\Resources\Admin;

use App\Models\Gedung;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Gedung untuk panel admin (tabel dan form edit). Termasuk draft.
 * - Tabel: eager load kategori, kecamatan, cover; withCount gambar dan jenisAcara.
 * - Form edit: tambahkan gambar, jenisAcara, fasilitas.
 *
 * @mixin Gedung
 */
class GedungAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'slug' => $this->slug,
            'url_publik' => url('/gedung/' . $this->slug),
            'status' => $this->status,
            'kategori_id' => $this->kategori_id,
            'kecamatan_id' => $this->kecamatan_id,
            'kategori' => $this->whenLoaded('kategori', fn () => $this->kategori->nama),
            'kecamatan' => $this->whenLoaded('kecamatan', fn () => $this->kecamatan->nama),
            'alamat' => $this->alamat,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'kapasitas_min' => $this->kapasitas_min,
            'kapasitas_max' => $this->kapasitas_max,
            'harga_mulai' => $this->harga_mulai,
            'satuan_harga' => $this->satuan_harga,
            'durasi_sesi_jam' => $this->durasi_sesi_jam,
            'durasi_minimal' => $this->durasi_minimal,
            'deskripsi' => $this->deskripsi,
            'kontak_nama' => $this->kontak_nama,
            'kontak_wa' => $this->kontak_wa,
            'kontak_telepon' => $this->kontak_telepon,
            'url_booking' => $this->url_booking,
            'url_website' => $this->url_website,
            'instagram' => $this->instagram,
            'sumber_data' => $this->sumber_data,
            'sumber_id' => $this->sumber_id,
            'terakhir_diverifikasi' => $this->terakhir_diverifikasi?->format('Y-m-d'),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'cover_url' => $this->whenLoaded('cover', fn () => $this->cover ? $disk->url($this->cover->path) : null),
            'jumlah_foto' => $this->whenCounted('gambar'),
            // Hanya dihitung kalau jumlah foto & jenis acara sudah di-withCount (tanpa N+1).
            'alasan_belum_publish' => $this->when(
                isset($this->gambar_count, $this->jenis_acara_count),
                fn () => $this->alasanBelumPublish()
            ),
            'gambar' => $this->whenLoaded('gambar', fn () => $this->gambar->map(fn ($g) => [
                'id' => $g->id,
                'url' => $disk->url($g->path),
                'urutan' => $g->urutan,
                'is_cover' => $g->is_cover,
            ])->all()),
            'jenis_acara' => $this->whenLoaded('jenisAcara', fn () => $this->jenisAcara->pluck('id')->all()),
            'fasilitas' => $this->whenLoaded('fasilitas', fn () => $this->fasilitas->pluck('id')->all()),
            'layanan_tambahan' => $this->whenLoaded('layananTambahan', fn () => $this->layananTambahan->sortBy('nama')
                ->map(fn ($l) => ['id' => $l->id, 'nama' => $l->nama, 'harga' => $l->harga, 'satuan' => $l->satuan])
                ->values()->all()),
        ];
    }
}
