<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$tmpOut = $root . '/lab9/_captures/lab9.docx';
$finalOut = $root . '/Лабораторна_робота_9_Refactoring_Sentry.docx';

$argv = [
    'build-docx-from-md.php',
    $root . '/lab9/_captures/REPORT9-WORD.md',
    $tmpOut,
    'Лабораторна робота №9 — архітектурний рефакторинг, тести, Sentry',
];

require __DIR__ . '/build-docx-from-md.php';

if (!is_file($tmpOut)) {
    fwrite(STDERR, "docx not built\n");
    exit(1);
}
copy($tmpOut, $finalOut);
echo 'FINAL ' . $finalOut . ' bytes=' . filesize($finalOut) . PHP_EOL;
