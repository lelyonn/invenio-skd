<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponse
{
    /**
     * Respon JSON standar untuk operasi berhasil.
     */
    protected function successResponse(mixed $data = null, string $message = 'Berhasil memproses permintaan.', int $status = 200, array $extraMeta = []): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ];

        if (! empty($extraMeta)) {
            $payload['meta'] = $extraMeta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Respon JSON standar untuk data dengan paginasi.
     */
    protected function paginatedResponse(LengthAwarePaginator $paginator, mixed $resourceData, string $message = 'Berhasil mengambil data.', array $extraMeta = []): JsonResponse
    {
        $meta = array_merge([
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ], $extraMeta);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceData,
            'meta' => $meta,
            'errors' => null,
        ], 200);
    }

    /**
     * Respon JSON standar untuk penanganan kesalahan / error.
     */
    protected function errorResponse(string $message = 'Terjadi kesalahan.', int $status = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }
}

