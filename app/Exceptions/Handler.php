<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Format gagal seragam untuk /api/* (docs/04-API-SPEC.md bagian 1)
        $this->renderable(function (ValidationException $e, Request $request) {
            if ($this->untukApi($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid',
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $this->renderable(function (AuthenticationException $e, Request $request) {
            if ($this->untukApi($request)) {
                return $this->gagal('Silakan login terlebih dahulu.', 401);
            }
        });

        $this->renderable(function (NotFoundHttpException $e, Request $request) {
            if ($this->untukApi($request)) {
                return $this->gagal('Data tidak ditemukan.', 404);
            }
        });

        $this->renderable(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($this->untukApi($request)) {
                return $this->gagal('Metode tidak didukung.', 405);
            }
        });

        $this->renderable(function (ThrottleRequestsException $e, Request $request) {
            if ($this->untukApi($request)) {
                return $this->gagal('Terlalu banyak permintaan. Coba lagi sebentar lagi.', 429, $e->getHeaders());
            }
        });
    }

    private function untukApi(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }

    private function gagal(string $pesan, int $status, array $header = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $pesan], $status, $header);
    }
}
