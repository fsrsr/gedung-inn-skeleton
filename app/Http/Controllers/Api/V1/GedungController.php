<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\GedungIndexRequest;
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
}
