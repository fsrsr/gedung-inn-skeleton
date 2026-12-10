<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends ApiController
{
    /** GET /api/v1/admin/dashboard (FR-33). */
    public function index(DashboardService $service): JsonResponse
    {
        return $this->sukses($service->ringkasan(), 'Ringkasan dashboard berhasil dimuat');
    }
}
