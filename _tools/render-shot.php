<?php

declare(strict_types=1);

/**
 * Render a terminal-style PNG screenshot from source files.
 *
 * Usage: php render-shot.php <out.png> <title> <width> <file[:start-end]> [file...]
 *
 * Style matches render-terminal-html.php (mode=code), but with configurable
 * width/font so Word output stays readable (12px font at ~760px width).
 */

$chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
$outPng = $argv[1];
$title = $argv[2];
$width = (int) $argv[3];
$specs = array_slice($argv, 4);

if ($specs === []) {
    fwrite(STDERR, "no source files given\n");
    exit(1);
}

$fontPx = 12;
$lineH = 16;
$charW = 7.2;
$maxChars = (int) floor(($width - 44) / $charW);

$lines = [];
foreach ($specs as $spec) {
    $start = null;
    $end = null;
    $path = $spec;
    if (preg_match('/^(.+):(\d+)-(\d+)$/', $spec, $m)) {
        $path = $m[1];
        $start = (int) $m[2];
        $end = (int) $m[3];
    }
    if (!is_file($path)) {
        fwrite(STDERR, "missing source: {$path}\n");
        exit(1);
    }
    $rel = str_replace('D:/PhPLabs/ci-cd-lab/', '', str_replace('\\', '/', $path));
    $lines[] = '// ===== ' . $rel . ($start !== null ? " (рядки {$start}-{$end})" : '') . ' =====';
    $src = file($path, FILE_IGNORE_NEW_LINES) ?: [];
    $sel = [];
    $idx = 0;
    foreach ($src as $ln) {
        $idx++;
        if ($start !== null && ($idx < $start || $idx > $end)) {
            continue;
        }
        $sel[] = rtrim($ln, "\r\n");
    }
    while ($sel !== [] && trim((string) $sel[0]) === '') {
        array_shift($sel);
    }
    while ($sel !== [] && trim((string) end($sel)) === '') {
        array_pop($sel);
    }
    foreach ($sel as $ln) {
        $lines[] = $ln;
    }
}

/* strip ESC / BOM / trailing spaces, drop empty lines, wrap long lines */
$clean = [];
foreach ($lines as $l) {
    $l = str_replace("\x1b", '', $l);
    $l = str_replace("﻿", '', $l);
    $l = preg_replace('/[ \t]+$/u', '', $l) ?? $l;
    if (trim($l) === '') {
        continue;
    }
    if (mb_strlen($l) > $maxChars) {
        $rest = $l;
        while (mb_strlen($rest) > $maxChars) {
            $clean[] = mb_substr($rest, 0, $maxChars);
            $rest = mb_substr($rest, $maxChars);
        }
        $clean[] = $rest;
    } else {
        $clean[] = $l;
    }
}

$body = '';
foreach ($clean as $t) {
    $cls = 'ln';
    $style = '';
    if (str_starts_with($t, '//') || str_starts_with($t, '#') || str_starts_with($t, '*') || str_starts_with($t, '/*')) {
        $cls = 'ln green';
        $style = 'color: rgb(106, 190, 106);';
    } elseif (preg_match('/^(abstract |final )?class /', $t) || preg_match('/^(public|private|protected|static|use|namespace|return|function|foreach|if|else|new|throw) /', $t) || str_starts_with($t, '<?php') || str_starts_with($t, 'declare')) {
        $cls = 'ln cyan';
        $style = 'color: rgb(86, 182, 230);';
    } elseif (str_starts_with($t, '$') || str_starts_with($t, '>>> ')) {
        $cls = 'ln yellow';
        $style = 'color: rgb(220, 220, 170);';
    }
    $body .= '<div class="' . $cls . '" style="' . $style . '">' . htmlspecialchars($t, ENT_QUOTES) . '</div>';
}

$height = 60 + count($clean) * $lineH + 6;

$html = <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<style>
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #0c0c0c; }
  body { width: {$width}px; }
  .term { background: #0c0c0c; width: {$width}px; font: {$fontPx}px/{$lineH}px "Cascadia Mono", Consolas, monospace; color: rgb(212,212,212); }
  .bar { height: 42px; background: rgb(32,32,32); display: flex; align-items: center; padding: 0 14px; gap: 8px; }
  .dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
  .title { margin-left: 10px; font: 12px/1 "Segoe UI", Arial, sans-serif; color: rgb(190,190,190); }
  .ln { height: {$lineH}px; white-space: pre-wrap; word-break: break-all; padding: 0 16px; }
  .ln.cyan { color: rgb(86, 182, 230); }
  .ln.green { color: rgb(106, 190, 106); }
  .ln.yellow { color: rgb(220, 220, 170); }
</style>
</head>
<body>
  <div class="term">
    <div class="bar"><span class="dot" style="background:#ff5f56"></span><span class="dot" style="background:#febc2e"></span><span class="dot" style="background:#28c840"></span><span class="title">{$title}</span></div>
    {$body}
  </div>
</body>
</html>
HTML;

$htmlPath = preg_replace('/\.png$/i', '.html', $outPng);
file_put_contents($htmlPath, $html);
echo 'HTML ' . $htmlPath . ' lines=' . count($clean) . ' size=' . $width . 'x' . $height . PHP_EOL;

$cmd = '"' . $chrome . '" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1'
    . ' --no-first-run --user-data-dir="C:/Users/Alex/AppData/Local/Temp/opencode/chrome-profile"'
    . ' --screenshot="' . $outPng . '" --window-size="' . $width . ',' . $height . '"'
    . ' --default-background-color=00000000'
    . ' "file:///' . str_replace('\\', '/', $htmlPath) . '" 2>&1';
exec($cmd, $output, $rc);
unset($output);

if (!is_file($outPng)) {
    fwrite(STDERR, "chrome failed (rc={$rc}) for {$outPng}\n");
    exit(1);
}
echo 'PNG ' . $outPng . ' bytes=' . filesize($outPng) . PHP_EOL;
