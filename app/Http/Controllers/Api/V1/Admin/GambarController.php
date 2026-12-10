<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\StoreGambarRequest;
use App\Http\Requests\Admin\UpdateGambarRequest;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Services\GedungAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/** Foto gedung (UC-12, FR-32). Respons selalu berisi daftar foto terbaru gedung itu. */
class GambarController extends ApiController
{
    public function __construct(private readonly GedungAdminService $service)
    {
    }

    /** POST /api/v1/admin/gedung/{gedung}/gambar (multipart, field gambar[]) */
    public function store(StoreGambarRequest $request, Gedung $gedung): JsonResponse
    {
        $baru = $this->service->tambahGambar($gedung, $request->file('gambar'));

        return $this->sukses(
            ['gambar' => $this->daftar($gedung)],
            count($baru) . ' foto berhasil diunggah',
            status: 201
        );
    }

    /** PATCH /api/v1/admin/gambar/{gambar}: { urutan } dan/atau { is_cover: true } */
    public function update(UpdateGambarRequest $request, GambarGedung $gambar): JsonResponse
    {
        $data = $request->validated();
        $pesan = [];

        if (array_key_exists('urutan', $data)) {
            $this->service->pindahkanGambar($gambar, (int) $data['urutan']);
            $pesan[] = 'Urutan foto diperbarui';
        }
        if (! empty($data['is_cover'])) {
            $this->service->jadikanCover($gambar);
            $pesan[] = 'Foto dijadikan cover';
        }

        return $this->sukses(['gambar' => $this->daftar($gambar->gedung)], implode('. ', $pesan));
    }

    /** DELETE /api/v1/admin/gambar/{gambar} */
    public function destroy(GambarGedung $gambar): JsonResponse
    {
        $gedung = $gambar->gedung;
        $hasil = $this->service->hapusGambar($gambar);

        $pesan = $hasil['jadi_draft']
            ? 'Foto dihapus. Gedung tidak punya foto lagi sehingga statusnya kembali ke draft.'
            : 'Foto berhasil dihapus';

        return $this->sukses(['gambar' => $this->daftar($gedung)] + $hasil, $pesan);
    }

    private function daftar(Gedung $gedung): array
    {
        $disk = Storage::disk('public');

        return $gedung->gambar()->get()->map(fn (GambarGedung $g) => [
            'id' => $g->id,
            'url' => $disk->url($g->path),
            'urutan' => $g->urutan,
            'is_cover' => $g->is_cover,
        ])->all();
    }
}
