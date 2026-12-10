<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\LayananRequest;
use App\Models\Gedung;
use App\Models\LayananTambahan;
use Illuminate\Http\JsonResponse;

/** Layanan tambahan per gedung (FR-25). Respons selalu berisi daftar layanan terbaru gedung itu. */
class LayananController extends ApiController
{
    /** POST /api/v1/admin/gedung/{gedung}/layanan */
    public function store(LayananRequest $request, Gedung $gedung): JsonResponse
    {
        $gedung->layananTambahan()->create($request->validated());

        return $this->sukses(['layanan' => $this->daftar($gedung)], 'Layanan berhasil ditambahkan', status: 201);
    }

    /** PUT /api/v1/admin/layanan/{layanan} */
    public function update(LayananRequest $request, LayananTambahan $layanan): JsonResponse
    {
        $layanan->update($request->validated());

        return $this->sukses(['layanan' => $this->daftar($layanan->gedung)], 'Layanan berhasil diperbarui');
    }

    /** DELETE /api/v1/admin/layanan/{layanan} */
    public function destroy(LayananTambahan $layanan): JsonResponse
    {
        $gedung = $layanan->gedung;
        $layanan->delete();

        return $this->sukses(['layanan' => $this->daftar($gedung)], "Layanan \"{$layanan->nama}\" berhasil dihapus");
    }

    public static function daftar(Gedung $gedung): array
    {
        return $gedung->layananTambahan()->orderBy('nama')->get(['id', 'nama', 'harga', 'satuan'])->toArray();
    }
}
