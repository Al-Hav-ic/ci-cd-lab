<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Invokable-контролер діагностики середовища (лаб. 9, замість closure у routes/web.php).
 */
class SystemInfoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'app' => config('app.name'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'environment' => app()->environment(),
        ]);
    }
}
