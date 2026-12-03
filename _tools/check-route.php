<?php

require __DIR__ . '/../ci-cd-lab/vendor/autoload.php';
$app = require __DIR__ . '/../ci-cd-lab/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo 'env=' . app()->environment() . ' local=' . (app()->isLocal() ? 'yes' : 'no') . PHP_EOL;
$routes = Illuminate\Support\Facades\Route::getRoutes();
foreach ($routes as $route) {
    if (str_contains($route->uri(), 'debug')) {
        echo $route->uri() . ' | ' . $route->getName() . PHP_EOL;
    }
}
try {
    $r = $routes->match(Illuminate\Http\Request::create('/debug/sentry-test'));
    echo 'match=' . $r->uri() . PHP_EOL;
} catch (Throwable $e) {
    echo 'match error=' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
}
