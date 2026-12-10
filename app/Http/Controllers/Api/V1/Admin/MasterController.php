<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\MasterRequest;
use App\Services\MasterAdminService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * CRUD master (UC-11): /api/v1/admin/kategori, /jenis-acara, /fasilitas.
 * Parameter {jenis} dibatasi di routes/api.php.
 */
class MasterController extends ApiController
{
    public function __construct(private readonly MasterAdminService $service)
    {
    }

    public function index(string $jenis): JsonResponse
    {
        return $this->sukses($this->service->daftar($jenis), "Data {$this->labelKecil($jenis)} berhasil dimuat");
    }

    public function store(MasterRequest $request, string $jenis): JsonResponse
    {
        $item = $this->service->simpan($jenis, null, $request->validated('nama'));

        return $this->sukses($this->daftarDengan($jenis, $item), "{$this->service->label($jenis)} \"{$item->nama}\" berhasil ditambahkan", status: 201);
    }

    public function update(MasterRequest $request, string $jenis, int $id): JsonResponse
    {
        $item = $this->service->simpan($jenis, $this->cari($jenis, $id), $request->validated('nama'));

        return $this->sukses($this->daftarDengan($jenis, $item), "{$this->service->label($jenis)} berhasil diperbarui");
    }

    public function destroy(string $jenis, int $id): JsonResponse
    {
        $item = $this->cari($jenis, $id);
        $this->service->hapus($jenis, $item);

        return $this->sukses(['daftar' => $this->service->daftar($jenis)], "{$this->service->label($jenis)} \"{$item->nama}\" berhasil dihapus");
    }

    private function cari(string $jenis, int $id): Model
    {
        return $this->service->model($jenis)::findOrFail($id);
    }

    private function daftarDengan(string $jenis, Model $item): array
    {
        return ['id' => $item->id, 'daftar' => $this->service->daftar($jenis)];
    }

    private function labelKecil(string $jenis): string
    {
        return mb_strtolower($this->service->label($jenis));
    }
}
