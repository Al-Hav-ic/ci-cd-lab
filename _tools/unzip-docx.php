<?php

declare(strict_types=1);

$src = $argv[1];
$out = rtrim($argv[2], '/');

if (! is_dir($out) && ! mkdir($out, 0777, true) && ! is_dir($out)) {
    fwrite(STDERR, "mkdir failed\n");
    exit(1);
}

$zip = new ZipArchive;
$ok = $zip->open($src);
if ($ok !== true) {
    fwrite(STDERR, "zip open failed: {$zip->getStatusString()}\n");
    exit(1);
}
$prefix = '';
$n = 0;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (str_starts_with($name, '/')) {
        $name = substr($name, 1);
    }
    $rel = ltrim($name, '/');
    $target = $out.'/'.$rel;
    if (str_ends_with($rel, '/')) {
        if (! is_dir($target) && ! mkdir($target, 0777, true) && ! is_dir($target)) {
            continue;
        }

        continue;
    }
    $dir = dirname($target);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        continue;
    }
    $data = $zip->getFromIndex($i);
    file_put_contents($target, (string) $data);
    $n++;
}
$zip->close();
echo "extracted {$n} files\n";
