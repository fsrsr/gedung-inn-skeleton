<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\StoreKlikRequest;
use App\Models\KlikKontak;
use Illuminate\Http\Response;

class KlikController extends ApiController
{
    /**
     * POST /api/v1/klik: catat klik tombol kontak (FR-14, BR-03).
     * Hanya gedung, kanal, flag estimasi, dan waktu. Tidak ada IP atau user agent.
     */
    public function store(StoreKlikRequest $request): Response
    {
        $data = $request->validated();

        KlikKontak::create([
            'gedung_id' => $data['gedung_id'],
            'kanal' => $data['kanal'],
            'dengan_estimasi' => (bool) ($data['dengan_estimasi'] ?? false),
        ]);

        return response()->noContent();
    }
}
