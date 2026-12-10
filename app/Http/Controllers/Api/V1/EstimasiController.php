<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\EstimasiRequest;
use App\Models\Gedung;
use App\Services\EstimasiService;
use App\Services\WhatsappMessageService;
use Illuminate\Http\JsonResponse;

class EstimasiController extends ApiController
{
    public function __construct(
        private readonly EstimasiService $estimasi,
        private readonly WhatsappMessageService $wa,
    ) {
    }

    /** POST /api/v1/estimasi: hitung estimasi + link WA berisi estimasi (FR-10, FR-13). */
    public function store(EstimasiRequest $request): JsonResponse
    {
        $data = $request->validated();
        $gedung = Gedung::with('layananTambahan')->findOrFail($data['gedung_id']);

        $hasil = $this->estimasi->hitung(
            $gedung,
            (int) $data['durasi'],
            (int) $data['jumlah_tamu'],
            $data['layanan'] ?? [],
        );

        $tanggal = $data['tanggal_rencana'] ?? null;
        $hasil['tanggal_rencana'] = $tanggal;
        $hasil['whatsapp_url'] = $this->wa->link($gedung, $this->wa->pesanEstimasi($gedung, $hasil, $tanggal));

        return $this->sukses($hasil, 'Estimasi berhasil dihitung');
    }
}
