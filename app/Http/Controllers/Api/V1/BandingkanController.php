<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\BandingkanRequest;
use App\Http\Resources\BandingkanResource;
use App\Models\Gedung;
use App\Services\BandingkanService;
use Illuminate\Http\JsonResponse;

class BandingkanController extends ApiController
{
    public function __construct(private readonly BandingkanService $service)
    {
    }

    /**
     * GET /api/v1/bandingkan?ids=1,2,3 (FR-08, BR-05).
     * Gedung yang sudah tidak publish/terhapus dikembalikan di `tidak_tersedia`
     * supaya frontend menghapusnya dari daftar bandingkan.
     */
    public function index(BandingkanRequest $request): JsonResponse
    {
        $ids = $request->ids();

        $gedung = Gedung::query()
            ->publish()
            ->whereKey($ids)
            ->with([
                'kategori:id,nama,slug',
                'kecamatan:id,nama',
                'cover:id,gedung_id,path',
                'fasilitas:id,nama',
                'jenisAcara:id,nama',
                'layananTambahan:id,gedung_id,nama,harga,satuan',
            ])
            ->withCount('gambar')
            ->get()
            ->sortBy(fn (Gedung $g) => array_search($g->id, $ids, true))
            ->values();

        $fasilitas = $gedung->flatMap->fasilitas->unique('id')->sortBy('nama')
            ->map(fn ($f) => ['id' => $f->id, 'nama' => $f->nama])->values()->all();

        return $this->sukses([
            'gedung' => BandingkanResource::collection($gedung)->resolve($request),
            'fasilitas' => $fasilitas,
            'sorotan' => $this->service->sorotan($gedung),
            'tidak_tersedia' => array_values(array_diff($ids, $gedung->pluck('id')->all())),
        ], $gedung->isEmpty() ? 'Gedung tidak ditemukan' : 'Data perbandingan berhasil dimuat');
    }
}
