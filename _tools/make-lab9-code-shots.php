<?php

declare(strict_types=1);

/**
 * Generate all lab 9 code / terminal screenshots with the Windows 11 renderer.
 */

$root = dirname(__DIR__);
$proj = $root . '/ci-cd-lab';
$out = $root . '/lab9/screenshots';
$cap = $root . '/lab9/_captures';
$renderer = __DIR__ . '/render-window-shot.php';
$php = PHP_BINARY;

$shots = [
    ['09-code-dto-product.png', 'ProductDTO.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/DTO/ProductDTO.php:13-56',
    ]],
    ['09-code-service-product-create.png', 'ProductService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/ProductService.php:13-45',
    ]],
    ['09-code-service-product-update.png', 'ProductService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/ProductService.php:47-74',
    ]],
    ['09-code-request-product.png', 'StoreProductRequest.php - ci-cd-lab - Visual Studio Code', 860, 'code', [
        $proj . '/app/Http/Requests/Product/StoreProductRequest.php:21-35',
        $proj . '/app/Http/Requests/Product/UpdateProductRequest.php:20-36',
    ]],
    ['09-code-controller-web-index.png', 'ProductController.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Http/Controllers/Web/ProductController.php:17-60',
    ]],
    ['09-code-controller-web-update.png', 'ProductController.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Http/Controllers/Web/ProductController.php:62-96',
    ]],
    ['09-code-controller-api.png', 'ProductApiController.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Http/Controllers/Api/V1/ProductApiController.php:95-108',
        $proj . '/app/Http/Controllers/Api/V1/ProductApiController.php:138-148',
        $proj . '/app/Http/Controllers/Api/V1/ProductApiController.php:165-173',
    ]],
    ['09-code-service-order-create.png', 'OrderService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/OrderService.php:18-60',
    ]],
    ['09-code-service-order-totals.png', 'OrderService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/OrderService.php:96-128',
    ]],
    ['09-code-service-review.png', 'ReviewService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/ReviewService.php:10-51',
    ]],
    ['09-code-service-category.png', 'CategoryService.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Services/CategoryService.php:11-49',
    ]],
    ['09-code-job.png', 'SendProductCreatedNotificationJob.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/app/Jobs/SendProductCreatedNotificationJob.php:14-36',
    ]],
    ['09-code-routes-api.png', 'api.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/routes/api.php:19-46',
    ]],
    ['09-code-routes-web.png', 'web.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/routes/web.php:23-51',
    ]],
    ['09-code-sentry.png', 'app.php - ci-cd-lab - Visual Studio Code', 860, 'code', [
        $proj . '/bootstrap/app.php:36-49',
        $proj . '/app/Http/Controllers/Diagnostics/SentryTestController.php:12-25',
    ]],
    ['09-code-tests-unit.png', 'ProductServiceTest.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/tests/Unit/ProductServiceTest.php:16-51',
    ]],
    ['09-code-tests-feature-create.png', 'ProductCrudRefactoringTest.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/tests/Feature/ProductCrudRefactoringTest.php:16-55',
    ]],
    ['09-code-tests-feature-web-api.png', 'ProductCrudRefactoringTest.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/tests/Feature/ProductCrudRefactoringTest.php:57-97',
    ]],
    ['09-code-tests-service.png', 'ServiceLayerRefactoringTest.php - ci-cd-lab - Visual Studio Code', 760, 'code', [
        $proj . '/tests/Feature/ServiceLayerRefactoringTest.php:17-60',
    ]],
    ['09-terminal-test.png', 'Windows PowerShell', 900, 'terminal', [
        $cap . '/test-output.txt',
    ]],
    ['09-terminal-routes.png', 'Windows PowerShell', 900, 'terminal', [
        $cap . '/route-cache.txt',
    ]],
    ['09-terminal-pint.png', 'Windows PowerShell', 760, 'terminal', [
        $cap . '/pint.txt',
    ]],
];

foreach ($shots as [$name, $title, $width, $mode, $specs]) {
    $cmd = escapeshellarg($php) . ' ' . escapeshellarg($renderer)
        . ' ' . escapeshellarg($out . '/' . $name)
        . ' ' . escapeshellarg($title)
        . ' ' . $width
        . ' ' . $mode;
    foreach ($specs as $spec) {
        $cmd .= ' ' . escapeshellarg($spec);
    }
    passthru($cmd, $rc);
    if ($rc !== 0) {
        fwrite(STDERR, "renderer failed for {$name} (rc={$rc})\n");
    }
}
