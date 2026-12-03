<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Invokable-контролер замість closure у маршрутах (лаб. 9): дозволяє route:cache.
 */
class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'service' => 'supermarket-api',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
