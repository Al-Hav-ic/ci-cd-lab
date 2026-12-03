<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogApiController;
use App\Http\Controllers\Api\V1\ProductApiController;
use App\Http\Controllers\Diagnostics\SentryTestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Версіонований REST API /api/v1 (лаб. 8, оптимізовано в лаб. 9)
|--------------------------------------------------------------------------
| Публічні: реєстрація/вхід за токеном, читання товарів та довідників.
| Захищені (auth:sanctum): вихід, створення/оновлення/видалення товарів —
| авторизація на рівні моделі через ProductPolicy ($this->authorize).
|
| Лаб. 9: CRUD — через apiResource (без create/edit), Route Model Binding
| ({product} -> Product $product), жодних closures (щоб працював route:cache).
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Публічні маршрути автентифікації та читання.
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::apiResource('products', ProductApiController::class)->only(['index', 'show']);
    Route::get('/categories', [CatalogApiController::class, 'categories'])->name('categories');
    Route::get('/discounts', [CatalogApiController::class, 'discounts'])->name('discounts');
    Route::get('/reviews', [CatalogApiController::class, 'reviews'])->name('reviews');

    // Захищені маршрути (вимагають Bearer-токен Sanctum).
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::apiResource('products', ProductApiController::class)->except(['index', 'show']);
    });

    // Діагностика Sentry з Bearer-токеном (лише APP_ENV=local).
    if (app()->isLocal()) {
        Route::get('/debug/sentry-test', SentryTestController::class)
            ->middleware('auth:sanctum')
            ->name('debug.sentry-test');
    }
});
