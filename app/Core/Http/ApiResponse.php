<?php

namespace App\Core\Http;

use Illuminate\Http\JsonResponse;

/**
 * One response shape for the platform APIs (new modules):
 *   { "success": true, "message": "...", "data": ..., "meta": {...} }
 *   { "success": false, "message": "...", "code": "SOME_CODE", "errors": {...} }
 */
trait ApiResponse
{
    protected function ok(mixed $data = null, ?string $message = null, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(array_filter([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta ?: null,
        ], fn ($v) => $v !== null), $status);
    }

    protected function fail(string $message, int $status = 422, ?string $code = null, array $errors = []): JsonResponse
    {
        return response()->json(array_filter([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors ?: null,
        ], fn ($v) => $v !== null), $status);
    }
}
