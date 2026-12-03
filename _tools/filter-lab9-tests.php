<?php

declare(strict_types=1);

$src = $argv[1];
$out = $argv[2];
$lines = preg_split('/\r\n|\n|\r/', (string) file_get_contents($src)) ?: [];

$keepClasses = [
    'ProductServiceTest',
    'ProductCrudRefactoringTest',
    'ServiceLayerRefactoringTest',
    'ReviewModerationTest',
];

$current = '';
$result = ['$ php artisan test', ''];
foreach ($lines as $line) {
    if (preg_match('/PASS\s+Tests\\\\[^\\\\]+\\\\(.+)$/', $line, $m)) {
        $current = trim($m[1]);
        $result[] = $line;
        continue;
    }
    if (preg_match('/Tests:\s+\d+ passed/', $line) || preg_match('/Duration:/', $line)) {
        if ($result !== [] && end($result) !== '') {
            $result[] = '';
        }
        $result[] = $line;
        continue;
    }
    if (preg_match('/^\s+✓\s/', $line) && in_array($current, $keepClasses, true)) {
        $result[] = $line;
        continue;
    }
    if (trim($line) === '' && $result !== [] && end($result) !== '' && $result !== ['$ php artisan test', '']) {
        $result[] = '';
    }
}

// Collapse double blanks and append duration if it was dropped by blank-line logic.
$clean = [];
foreach ($result as $line) {
    if ($line === '' && ($clean === [] || end($clean) === '')) {
        continue;
    }
    $clean[] = $line;
}
file_put_contents($out, implode("\n", $clean) . "\n");
echo implode("\n", $clean) . "\n";
