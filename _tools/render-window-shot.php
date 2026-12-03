<?php

declare(strict_types=1);

/**
 * Render a Windows 11-style window screenshot (PNG) from source files or a
 * captured terminal output file.
 *
 * Usage:
 *   php render-window-shot.php <out.png> <title> <width> code <file[:start-end]> [file...]
 *   php render-window-shot.php <out.png> <title> <width> terminal <capture.txt> [capture2.txt...]
 *
 * Unlike render-shot.php (macOS traffic lights), this draws a Windows 11
 * title bar with minimise / maximise / close buttons and Segoe UI chrome.
 * The editor body stays dark (VS Code / Windows Terminal dark theme).
 */

$chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
$outPng = $argv[1] ?? '';
$title = $argv[2] ?? 'Visual Studio Code';
$width = (int) ($argv[3] ?? 760);
$mode = $argv[4] ?? 'code';
$specs = array_slice($argv, 5);

if ($outPng === '' || $specs === []) {
    fwrite(STDERR, "usage: render-window-shot.php <out.png> <title> <width> code|terminal <specs...>\n");
    exit(1);
}

$fontPx = 11;
$lineH = 15;
$charW = 6.6;
$gutter = 20;               // 12 px outer margin + 8 px inner padding
$maxChars = (int) floor(($width - 2 * $gutter - 8) / $charW);

$lines = [];
$isTerminal = $mode === 'terminal';

if ($isTerminal) {
    foreach ($specs as $spec) {
        if (!is_file($spec)) {
            fwrite(STDERR, "missing capture: {$spec}\n");
            exit(1);
        }
        $raw = (string) file_get_contents($spec);
        $raw = preg_replace('/\x1b\[[0-9;?]*[A-Za-z]/', '', $raw) ?? $raw; // ANSI colours
        $raw = str_replace(["\r\n", "\r", "\xEF\xBB\xBF"], ["\n", "\n", ''], $raw);
        $raw = str_replace("\t", '    ', $raw);
        foreach (explode("\n", $raw) as $ln) {
            $lines[] = rtrim($ln);
        }
    }
    // drop leading/trailing blank lines, keep internal spacing
    while ($lines !== [] && trim((string) $lines[0]) === '') {
        array_shift($lines);
    }
    while ($lines !== [] && trim((string) end($lines)) === '') {
        array_pop($lines);
    }
} else {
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
        $idx = 0;
        foreach ($src as $ln) {
            $idx++;
            if ($start !== null && ($idx < $start || $idx > $end)) {
                continue;
            }
            $lines[] = rtrim($ln, "\r\n");
        }
    }
}

/* Normalise, wrap long lines. */
$clean = [];
foreach ($lines as $l) {
    $l = str_replace(["\x1b", "\u{FEFF}", "\u{00A0}"], ['', '', ' '], $l);
    $l = preg_replace('/[ \t]+$/u', '', $l) ?? $l;
    if (!$isTerminal && trim($l) === '') {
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
    $colour = 'rgb(212,212,212)';
    $trim = ltrim($t);
    if ($isTerminal) {
        if (str_starts_with($trim, '$ ') || str_starts_with($trim, '>>> ')) {
            $colour = 'rgb(78,201,176)';
        } elseif (preg_match('/PASS|passed|DONE|success|✓|OK\b/i', $t)) {
            $colour = 'rgb(106,190,106)';
        } elseif (preg_match('/FAIL|error|Error|Forbidden|Could not|not found/i', $t)) {
            $colour = 'rgb(240,120,120)';
        } elseif (preg_match('/^(INFO|Tests:|Duration:)|artisan/i', $trim)) {
            $colour = 'rgb(86,182,230)';
        } elseif (preg_match('/^#|^--/', $trim)) {
            $colour = 'rgb(150,150,150)';
        }
    } else {
        if (str_starts_with($t, '//') || str_starts_with($t, '#') || str_starts_with($t, '*') || str_starts_with($t, '/*')) {
            $colour = 'rgb(106,190,106)';
        } elseif (preg_match('/^(abstract |final )?class /', $t) || preg_match('/^(public|private|protected|static|use|namespace|return|function|foreach|if|else|new|throw|declare|\?>)/', $t) || str_starts_with($t, '<?php')) {
            $colour = 'rgb(86,182,230)';
        } elseif (str_starts_with($t, '$') || str_starts_with($t, '>>> ')) {
            $colour = 'rgb(220,220,170)';
        } elseif (preg_match('/^\s*[\'"].*[\'"],?$/', $t)) {
            $colour = 'rgb(206,145,120)';
        }
    }
    $body .= '<div class="ln" style="color:' . $colour . '">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</div>';
}

$titleH = 36;
$tabsH = $isTerminal ? 0 : 36;
$contentTop = 10;
$contentBottom = 12;
$innerHeight = $contentTop + count($clean) * $lineH + $contentBottom;
$height = 12 + $titleH + $tabsH + $innerHeight + 12;

$icon = $isTerminal
    ? '<span class="appicon termicon"><svg width="14" height="14" viewBox="0 0 14 14"><path d="M2 3l4 4-4 4" fill="none" stroke="#4ec9b0" stroke-width="1.8"/><path d="M7 11h5" stroke="#ddd" stroke-width="1.6"/></svg></span>'
    : '<span class="appicon"><svg width="15" height="15" viewBox="0 0 24 24"><path fill="#fff" d="M17.5 2 8 11.2 3.6 8.1 2 9.1v5.8l1.6 1 4.4-3.1L17.5 22 22 20V4zM4.8 12l2.2-1.6L4.8 9zM17.5 6.6v10.8L10 12z"/></svg></span>';

$tabSource = (string) ($specs[0] ?? 'file');
$tabSource = preg_replace('/:\d+-\d+$/', '', $tabSource) ?? $tabSource;
$tabName = htmlspecialchars(pathinfo($tabSource, PATHINFO_BASENAME), ENT_QUOTES, 'UTF-8');
$tabs = $isTerminal ? '' : <<<TABS
    <div class="tabs"><div class="tab">{$tabName}</div><div class="tabfill"></div></div>
TABS;

$html = <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<style>
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #eef1f5; }
  body { width: {$width}px; }
  .win { width: {$width}px; background: #1e1e1e; border: 1px solid #c9ced6; border-radius: 8px; overflow: hidden;
         box-shadow: 0 10px 26px rgba(15,23,42,.22); }
  .titlebar { height: {$titleH}px; background: #202020; display: flex; align-items: center; padding-left: 10px; }
  .appicon { display: inline-flex; width: 20px; height: 20px; align-items: center; justify-content: center; }
  .termicon { background: #111; border: 1px solid #3a3a3a; border-radius: 4px; }
  .apptitle { margin-left: 7px; color: #d7d7d7; font: 12.5px/1 "Segoe UI", Arial, sans-serif; }
  .winctrls { margin-left: auto; display: flex; height: 100%; align-items: stretch; }
  .wbtn { width: 46px; display: flex; align-items: center; justify-content: center; }
  .wbtn svg { display: block; }
  .wbtn.close { background: transparent; }
  .tabs { height: {$tabsH}px; background: #252526; display: flex; align-items: flex-end; padding-left: 8px; }
  .tab { height: 30px; background: #1e1e1e; color: #fff; font: 12px/30px "Segoe UI", Arial, sans-serif;
         padding: 0 16px; border-top: 1px solid #007acc; border-right: 1px solid #1b1b1b; }
  .tabfill { flex: 1; height: 30px; background: #2d2d2d; }
  .content { background: #0c0c0c; padding: {$contentTop}px 20px {$contentBottom}px; }
  .ln { height: {$lineH}px; white-space: pre-wrap; word-break: break-all; font: {$fontPx}px/{$lineH}px "Cascadia Mono", Consolas, "Courier New", monospace; }
</style>
</head>
<body>
  <div class="win">
    <div class="titlebar">
      {$icon}
      <span class="apptitle">{$title}</span>
      <span class="winctrls">
        <span class="wbtn"><svg width="10" height="10"><line x1="0" y1="5" x2="10" y2="5" stroke="#d8d8d8" stroke-width="1"/></svg></span>
        <span class="wbtn"><svg width="10" height="10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="#d8d8d8" stroke-width="1"/></svg></span>
        <span class="wbtn close"><svg width="10" height="10"><path d="M0 0l10 10M10 0L0 10" stroke="#d8d8d8" stroke-width="1.1"/></svg></span>
      </span>
    </div>
    {$tabs}
    <div class="content">
      {$body}
    </div>
  </div>
</body>
</html>
HTML;

$htmlPath = preg_replace('/\.png$/i', '.html', $outPng);
file_put_contents($htmlPath, $html);
echo 'HTML ' . $htmlPath . ' lines=' . count($clean) . ' size=' . $width . 'x' . $height . PHP_EOL;

$outPngAbs = str_starts_with($outPng, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $outPng) ? $outPng : getcwd() . DIRECTORY_SEPARATOR . $outPng;
$htmlPathAbs = str_starts_with($htmlPath, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $htmlPath) ? $htmlPath : getcwd() . DIRECTORY_SEPARATOR . $htmlPath;

$cmd = '"' . $chrome . '" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1'
    . ' --no-first-run --user-data-dir="C:/Users/Alex/AppData/Local/Temp/opencode/chrome-profile"'
    . ' --screenshot="' . $outPngAbs . '" --window-size="' . $width . ',' . $height . '"'
    . ' --default-background-color=FFEEF1F5'
    . ' "file:///' . str_replace('\\', '/', $htmlPathAbs) . '" 2>&1';
exec($cmd, $output, $rc);
unset($output);

if (!is_file($outPngAbs)) {
    fwrite(STDERR, "chrome failed (rc={$rc}) for {$outPng}\n");
    exit(1);
}
echo 'PNG ' . $outPng . ' bytes=' . filesize($outPng) . PHP_EOL;
