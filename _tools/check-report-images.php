<?php
$md = file_get_contents($argv[1]);
preg_match_all('/!\[[^\]]*\]\(([^)]+)\)/', $md, $m);
$missing = [];
foreach ($m[1] as $p) {
    $full = dirname($argv[1]) . '/' . $p;
    if (!is_file($full)) {
        $missing[] = $p;
    }
}
echo 'images=' . count($m[1]) . ' missing=' . count($missing) . PHP_EOL;
foreach ($missing as $p) {
    echo 'MISSING ' . $p . PHP_EOL;
}
