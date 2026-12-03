<?php

declare(strict_types=1);

namespace App\Http\Controllers\Diagnostics;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Діагностичний маршрут для перевірки Sentry (лаб. 9, Етап 6).
 *
 * Маршрут реєструється лише при APP_ENV=local (routes/web.php і routes/api.php),
 * а виняток кидається від імені авторизованого користувача — щоб у Sentry з'явилась
 * секція User (ID та Email) поряд із Stack Trace.
 */
class SentryTestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        throw new RuntimeException('Тестовий виняток для перевірки інтеграції Sentry (ЛР No9)');
    }
}
