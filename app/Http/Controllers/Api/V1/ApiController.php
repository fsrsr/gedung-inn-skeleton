<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/** Format respons seragam docs/04-API-SPEC.md bagian 1. */
abstract class ApiController extends Controller
{
    protected function sukses(mixed $data, string $pesan, ?array $meta = null, int $status = 200): JsonResponse
    {
        $isi = ['success' => true, 'message' => $pesan, 'data' => $data];

        if ($meta !== null) {
            $isi['meta'] = $meta;
        }

        return response()->json($isi, $status);
    }

    protected function metaPaginasi(LengthAwarePaginator $p): array
    {
        return [
            'current_page' => $p->currentPage(),
            'per_page' => $p->perPage(),
            'total' => $p->total(),
            'last_page' => $p->lastPage(),
            'from' => $p->firstItem(),
            'to' => $p->lastItem(),
        ];
    }
}
