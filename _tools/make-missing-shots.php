<?php

declare(strict_types=1);

/**
 * Generate the missing code screenshots for lab 4 (and re-render the
 * overly tall lab 6 code shots with page-friendly geometry).
 *
 * Output width 760px, font 12px -> readable when embedded in Word.
 */

$root = 'D:/PhPLabs/ci-cd-lab';
$tools = 'D:/PhPLabs/_tools';
$php = 'D:/PhPLabs/_tools/php/php.exe';

$shots = [
    // lab 4 - missing
    ['lab4', '01-abstract-entity.png', 'AbstractEntity.php', ['app/Domain/AbstractEntity.php']],
    ['lab4', '02a-product.png', 'Product.php (домен)', ['app/Domain/Product.php']],
    ['lab4', '02b-customer.png', 'Customer.php (домен)', ['app/Domain/Customer.php']],
    ['lab4', '03-json-export-trait.png', 'ExportableInterface + JsonExportTrait', ['app/Interfaces/ExportableInterface.php', 'app/Traits/JsonExportTrait.php']],
    ['lab4', '04-database-singleton.png', 'Database.php - Singleton', ['app/Core/Database.php']],
    ['lab4', '05-entity-factory.png', 'EntityFactory.php', ['app/Core/EntityFactory.php']],
    ['lab4', '06a-entity-service.png', 'EntityService.php - DI', ['app/Services/EntityService.php']],
    ['lab4', '06b-loggers.png', 'ConsoleLogger + FileLogger', ['app/Services/ConsoleLogger.php', 'app/Services/FileLogger.php']],
    ['lab4', '08a-store.png', 'Tasks/Store.php', ['app/Tasks/Store.php']],
    ['lab4', '08b-person-student.png', 'Person -> Student', ['app/Tasks/Person.php', 'app/Tasks/Student.php']],
    ['lab4', '08c-teacher-head.png', 'Teacher -> DepartmentHead', ['app/Tasks/Teacher.php', 'app/Tasks/DepartmentHead.php']],
    ['lab4', '08d-triangle.png', 'Tasks/Triangle.php', ['app/Tasks/Triangle.php']],
    // lab 6 - re-render tall shots with splits
    ['lab6', '18a-category-model.png', 'Category.php (Eloquent)', ['app/Models/Category.php']],
    ['lab6', '18b-product-model.png', 'Product.php (Eloquent)', ['app/Models/Product.php']],
    ['lab6', '19a-order-model.png', 'Order.php (Eloquent)', ['app/Models/Order.php']],
    ['lab6', '19b-discount-model.png', 'Discount.php (Eloquent)', ['app/Models/Discount.php']],
    ['lab6', '20a-database-seeder.png', 'DatabaseSeeder.php (1/2)', ['database/seeders/DatabaseSeeder.php:1-45']],
    ['lab6', '20b-database-seeder.png', 'DatabaseSeeder.php (2/2)', ['database/seeders/DatabaseSeeder.php:46-90']],
    ['lab6', '21a-category-factory.png', 'CategoryFactory.php', ['database/factories/CategoryFactory.php']],
    ['lab6', '21b-product-factory.png', 'ProductFactory.php', ['database/factories/ProductFactory.php']],
    ['lab6', '22a-product-controller.png', 'ProductController.php (1/2)', ['app/Http/Controllers/ProductController.php:1-48']],
    ['lab6', '22b-product-controller.png', 'ProductController.php (2/2)', ['app/Http/Controllers/ProductController.php:49-95']],
    ['lab6', '23a-order-controller.png', 'OrderController.php (1/3)', ['app/Http/Controllers/OrderController.php:1-44']],
    ['lab6', '23b-order-controller.png', 'OrderController.php (2/3)', ['app/Http/Controllers/OrderController.php:45-88']],
    ['lab6', '23c-order-controller.png', 'OrderController.php (3/3)', ['app/Http/Controllers/OrderController.php:89-127']],
    ['lab6', '24a-routes.png', 'routes/web.php (1/2)', ['routes/web.php:1-32']],
    ['lab6', '24b-routes.png', 'routes/web.php (2/2)', ['routes/web.php:33-60']],
];

$width = 760;
$failed = [];
foreach ($shots as [$lab, $name, $title, $files]) {
    $out = 'D:/PhPLabs/' . $lab . '/screenshots/' . $name;
    $args = array_map(static fn (string $f): string => $root . '/' . $f, $files);
    $cmd = [$php, $tools . '/render-shot.php', $out, $title, (string) $width, ...$args];
    $cmdStr = implode(' ', array_map(
        static fn (string $s): string => '"' . $s . '"',
        $cmd
    ));
    exec($cmdStr . ' 2>&1', $output, $rc);
    echo implode(' | ', $output) . PHP_EOL;
    if ($rc !== 0 || !is_file($out)) {
        $failed[] = $name;
    }
    unset($output);
}

echo $failed === [] ? 'ALL SHOTS OK' : 'FAILED: ' . implode(', ', $failed);
echo PHP_EOL;
