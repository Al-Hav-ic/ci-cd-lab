<?php
foreach (glob($argv[1] . '/*.png') as $f) {
    $s = getimagesize($f);
    echo basename($f) . ' ' . $s[0] . 'x' . $s[1] . PHP_EOL;
}
