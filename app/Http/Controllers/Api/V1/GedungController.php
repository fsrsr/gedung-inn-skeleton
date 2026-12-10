<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\GedungIndexRequest;
use App\Http\Resources\GedungDetailResource;
use App\Http\Resources\GedungResource;
use App\Models\Gedung;
use Illuminate\Http\JsonResponse;

class GedungController extends ApiController
{
    /** GET /api/v1/gedung: daftar gedung publish + filter + sort + pagination (FR-01 s.d. FR-05). */
    public function index(GedungIndexRequest $request): JsonResponse
    {
        $gedung = Gedung::query()
            ->publish()
            ->filter($request->filter())
            ->urutkan($request->validated('sort'))
            ->with([
                'kategori:id,nama,slug',
                'kecamatan:id,nama',
                'cover:id,gedung_id,path',
            ])
            ->withCount('gambar')
            ->paginate($request->perPage())
            ->withQueryString();

        $pesan = $gedung->total() > 0 ? 'Data gedung berhasil dimuat' : 'Gedung tidak ditemukan';

        return $this->sukses(
            GedungResource::collection($gedung->items())->resolve($request),
            $pesan,
            $this->metaPaginasi($gedung),
        );
    }

    /** GET /api/v1/gedung/{slug}: detail gedung publish + kanal kontak (FR-06, FR-12). Draft = 404. */
    public function show(string $slug): JsonResponse
    {
        $gedung = Gedung::query()
            ->publish()
            ->where('slug', $slug)
            ->with([
                'kategori:id,nama,slug',
                'kecamatan:id,nama',
                'gambar:id,gedung_id,path,caption,urutan,is_cover',
                'fasilitas:id,nama,ikon',
                'jenisAcara:id,nama,slug',
                'layananTambahan:id,gedung_id,nama,harga,satuan',
            ])
            ->firstOrFail();

        return $this->sukses(
            (new GedungDetailResource($gedung))->resolve(request()),
            'Detail gedung berhasil dimuat',
        );
    }
}
