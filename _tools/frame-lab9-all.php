<?php

declare(strict_types=1);

/**
 * Frame all lab 9 page screenshots in a Windows Chrome window.
 * Raw captures live in _captures/raw and are never overwritten.
 */

$root = dirname(__DIR__);
$raw = $root . '/lab9/_captures/raw/';
$out = $root . '/lab9/screenshots/';
$framer = __DIR__ . '/frame-browser-shot.php';

$shots = [
    '09-web-home.png' => ['Головна — Супермаркет', 'http://127.0.0.1:8000/'],
    '09-web-catalog.png' => ['Каталог товарів', 'http://127.0.0.1:8000/shop'],
    '09-web-login.png' => ['Вхід у систему', 'http://127.0.0.1:8000/login'],
    '09-web-swagger.png' => ['Swagger UI — API documentation', 'http://127.0.0.1:8000/api/documentation'],
    '09-web-catalog-owner.png' => ['Каталог товарів — Олена Власниця', 'http://127.0.0.1:8000/shop'],
    '09-web-create-form.png' => ['Створення нового товару', 'http://127.0.0.1:8000/shop/create'],
    '09-web-created-flash.png' => ['Каталог товарів — товар створено', 'http://127.0.0.1:8000/shop'],
    '09-web-validation.png' => ['Створення товару — помилки валідації', 'http://127.0.0.1:8000/shop/create'],
    '09-web-403.png' => ['403 Forbidden — доступ заборонено', 'http://127.0.0.1:8000/shop/1/edit'],
    '09-web-sentry-error.png' => ['500 Internal Server Error — RuntimeException', 'http://127.0.0.1:8000/debug/sentry-test'],
    '09-github-pr.png' => ['Лабораторна №9 · Pull Request #27', 'https://github.com/Al-Hav-ic/ci-cd-lab/pull/27'],
    '09-github-actions.png' => ['Actions · Лабораторна №9', 'https://github.com/Al-Hav-ic/ci-cd-lab/actions/runs/47208082026'],
    '09-github-pr-files.png' => ['Files changed · Pull Request #27', 'https://github.com/Al-Hav-ic/ci-cd-lab/pull/27/files'],
    '09-github-commits.png' => ['Commits · main', 'https://github.com/Al-Hav-ic/ci-cd-lab/commits/main'],
];

foreach ($shots as $name => [$title, $url]) {
    $in = $raw . $name;
    if (!is_file($in)) {
        fwrite(STDERR, "missing raw shot: {$in}\n");
        continue;
    }
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($framer)
        . ' ' . escapeshellarg($in)
        . ' ' . escapeshellarg($out . $name)
        . ' ' . escapeshellarg($title)
        . ' ' . escapeshellarg($url);
    passthru($cmd, $rc);
    if ($rc !== 0) {
        fwrite(STDERR, "framer failed for {$name} (rc={$rc})\n");
    }
}
