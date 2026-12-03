<?php
$f = $argv[1];
$s = file_get_contents($f);
echo 'check=' . substr_count($s, "\xE2\x9C\x93") . ' question=' . substr_count($s, '?') . ' bytes=' . strlen($s) . PHP_EOL;
