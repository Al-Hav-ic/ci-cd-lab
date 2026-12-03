<?php

declare(strict_types=1);

[, $input, $outFile, $title, $width, $mode] = $argv;
$raw = file_get_contents($input);
$clean = str_replace("\x1b", '', $raw);
$clean = str_replace('﻿', '', $clean);
$clean = preg_replace('/[ \t]+$/u', '', $clean) ?? $clean;
$lines = [];
foreach (explode("\n", $clean) as $l) {
    $t = trim($l);
    if ($t !== '') {
        $lines[] = $t;
    }
}
$mode = $mode ?? 'terminal';

$lineCount = count($lines);
$lineHeight = 22;
$height = 60 + $lineCount * $lineHeight;
$fontSize = 15;
$charW = 9.0;
$maxChars = (int) floor(($width - 44) / $charW);
$rendered = [];
foreach ($lines as $l) {
    if (mb_strlen($l) > $maxChars) {
        $rest = $l;
        while (mb_strlen($rest) > $maxChars) {
            $rendered[] = ['text' => mb_substr($rest, 0, $maxChars), 'cls' => 'ln'];
            $rest = mb_substr($rest, $maxChars);
        }
        $rendered[] = ['text' => $rest, 'cls' => 'ln'];
    } else {
        $rendered[] = ['text' => $l, 'cls' => 'ln'];
    }
}

$body = '';
foreach ($rendered as $r) {
    $cls = 'ln';
    $style = '';
    $t = $r['text'];
    if ($mode === 'code') {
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
    } elseif (str_starts_with($t, '$ ') || str_starts_with($t, '>>> ')) {
        $cls = 'ln prompt';
        $style = 'color: rgb(78, 201, 176);';
    } elseif (str_starts_with($t, 'HTTP/1.1')) {
        $cls = 'ln cyan';
        $style = 'color: rgb(86, 182, 230);';
    } elseif (preg_match('/FAIL|PASS|passed|OK\b|success|→|DONE/i', $t)) {
        $cls = 'ln green';
        $style = 'color: rgb(106, 190, 106);';
    } elseif (preg_match('/FAIL|error|Error|Forbidden|Not Found|access_denied/i', $t)) {
        $cls = 'ln red';
        $style = 'color: rgb(240, 120, 120);';
    } elseif (str_starts_with($t, 'INFO') || str_starts_with($t, 'Tests:')) {
        $cls = 'ln cyan';
        $style = 'color: rgb(86, 182, 230);';
    } elseif (str_starts_with($t, '--')) {
        $cls = 'ln muted';
        $style = 'color: rgb(140, 140, 140);';
    }
    $body .= '<div class="'.$cls.'" style="'.$style.'">'.htmlspecialchars($t, ENT_QUOTES).'</div>';
}

$html = <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #0c0c0c; }
  body { width: {$width}px; }
  .term { background: #0c0c0c; width: {$width}px; font: {$fontSize}px/22px "Cascadia Mono", Consolas, monospace; color: rgb(212,212,212); }
  .bar { height: 42px; background: rgb(32,32,32); display: flex; align-items: center; padding: 0 14px; gap: 8px; }
  .dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
  .title { margin-left: 10px; font: 12px/1 "Segoe UI", Arial, sans-serif; color: rgb(190,190,190); }
  .ln { height: 22px; white-space: pre-wrap; word-break: break-all; padding: 0 16px; }
  .ln.prompt { color: rgb(78, 201, 176); }
  .ln.cyan { color: rgb(86, 182, 230); }
  .ln.green { color: rgb(106, 190, 106); }
  .ln.red { color: rgb(240, 120, 120); }
  .ln.yellow { color: rgb(220, 220, 170); }
  .ln.muted { color: rgb(140, 140, 140); }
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

file_put_contents($outFile, $html);
echo 'Built '.$outFile.PHP_EOL;
