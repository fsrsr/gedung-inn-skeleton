<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\StatistikKlikRequest;
use App\Services\StatistikKlikService;
use Illuminate\Http\JsonResponse;

class StatistikKlikController extends ApiController
{
    public function __construct(private readonly StatistikKlikService $service)
    {
    }

    /** GET /api/v1/admin/statistik-klik (FR-29, UC-10). */
    public function index(StatistikKlikRequest $request): JsonResponse
    {
        [$dari, $sampai] = $request->rentang();
        $gedungId = $request->filled('gedung_id') ? $request->integer('gedung_id') : null;

        return $this->sukses($this->service->hitung($dari, $sampai, $gedungId), 'Statistik klik berhasil dimuat');
    }
}
