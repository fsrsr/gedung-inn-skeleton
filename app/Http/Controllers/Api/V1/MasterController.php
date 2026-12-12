<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Fasilitas;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;

class MasterController extends ApiController
{
    /**
     * GET /api/v1/master: data dropdown filter katalog.
     * Kategori membawa jumlah_gedung (hanya gedung publish) untuk "kategori populer" di beranda (S5-3).
     */
    public function index(): JsonResponse
    {
        return $this->sukses([
            'kategori' => Kategori::orderBy('nama')
                ->withCount(['gedung as jumlah_gedung' => fn ($q) => $q->publish()])
                ->get(['id', 'nama', 'slug']),
            'kecamatan' => Kecamatan::orderBy('nama')->get(['id', 'nama']),
            'jenis_acara' => JenisAcara::orderBy('nama')->get(['id', 'nama', 'slug']),
            'fasilitas' => Fasilitas::orderBy('nama')->get(['id', 'nama', 'ikon']),
        ], 'Data master berhasil dimuat');
    }
}
