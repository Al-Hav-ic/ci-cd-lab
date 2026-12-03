<?php

declare(strict_types=1);

/**
 * Wrap a page screenshot in a Windows 11 Chrome browser frame.
 *
 * Usage: php frame-browser-shot.php <in.png> <out.png> <tab-title> <url>
 */

$chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
[$self, $in, $out, $tabTitle, $url] = $argv + [null, null, null, 'Сторінка', 'http://127.0.0.1:8000'];

if (!is_file((string) $in)) {
    fwrite(STDERR, "missing input: {$in}\n");
    exit(1);
}

$size = getimagesize((string) $in);
if ($size === false) {
    fwrite(STDERR, "cannot read image size: {$in}\n");
    exit(1);
}
[$imgW, $imgH] = $size;
$data = base64_encode((string) file_get_contents((string) $in));

$chromeH = 116;
$height = $chromeH + $imgH;
$tabTitleEsc = htmlspecialchars((string) $tabTitle, ENT_QUOTES, 'UTF-8');
$urlEsc = htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8');

$html = <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<style>
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #eef1f5; }
  body { width: {$imgW}px; }
  .browser { width: {$imgW}px; border: 1px solid #b9c0ca; border-radius: 9px; overflow: hidden;
             box-shadow: 0 12px 30px rgba(15,23,42,.22); background: #dee1e6; }
  .titlebar { height: 38px; background: #dee1e6; display: flex; align-items: flex-end; padding: 0 0 0 8px; }
  .tab { height: 32px; width: 250px; background: #ffffff; border-radius: 8px 8px 0 0; display: flex; align-items: center;
         padding: 0 12px; gap: 8px; font: 12px/1 "Segoe UI", Arial, sans-serif; color: #202124; }
  .favicon { width: 15px; height: 15px; border-radius: 50%; background: #1a73e8; color: #fff; font: 700 9px/15px "Segoe UI"; text-align: center; }
  .tabtitle { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; flex: 1; }
  .tabx { color: #5f6368; font-size: 13px; }
  .newtab { width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; color: #5f6368; font: 18px/1 "Segoe UI"; }
  .winctrls { margin-left: auto; display: flex; align-self: flex-start; height: 34px; }
  .wbtn { width: 46px; height: 100%; display: flex; align-items: center; justify-content: center; }
  .toolbar { height: 40px; background: #ffffff; display: flex; align-items: center; padding: 0 10px; gap: 10px; border-bottom: 1px solid #e8eaed; }
  .navbtn { width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; color: #5f6368; font: 16px/1 "Segoe UI Symbol"; }
  .address { flex: 1; height: 30px; background: #f1f3f4; border-radius: 15px; display: flex; align-items: center; padding: 0 12px; gap: 8px;
             font: 12.5px/1 "Segoe UI", Arial, sans-serif; color: #202124; }
  .lock { color: #188038; font-size: 12px; }
  .url { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
  .star { color: #5f6368; font-size: 15px; }
  .profile { width: 22px; height: 22px; border-radius: 50%; background: #1a73e8; color: #fff; font: 700 10px/22px "Segoe UI"; text-align: center; margin-left: 2px; }
  img { display: block; width: {$imgW}px; height: {$imgH}px; }
</style>
</head>
<body>
  <div class="browser">
    <div class="titlebar">
      <div class="tab"><span class="favicon">S</span><span class="tabtitle">{$tabTitleEsc}</span><span class="tabx">×</span></div>
      <div class="newtab">+</div>
      <div class="winctrls">
        <span class="wbtn"><svg width="10" height="10"><line x1="0" y1="5" x2="10" y2="5" stroke="#3c4043" stroke-width="1"/></svg></span>
        <span class="wbtn"><svg width="10" height="10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="#3c4043" stroke-width="1"/></svg></span>
        <span class="wbtn"><svg width="10" height="10"><path d="M0 0l10 10M10 0L0 10" stroke="#3c4043" stroke-width="1.1"/></svg></span>
      </div>
    </div>
    <div class="toolbar">
      <span class="navbtn">←</span><span class="navbtn">→</span><span class="navbtn">⟳</span>
      <div class="address"><span class="lock">🔒</span><span class="url">{$urlEsc}</span><span class="star">☆</span></div>
      <span class="profile">A</span>
    </div>
    <img src="data:image/png;base64,{$data}" alt="">
  </div>
</body>
</html>
HTML;

$htmlPath = preg_replace('/\.png$/i', '.html', (string) $out);
file_put_contents($htmlPath, $html);

$outAbs = preg_match('/^[A-Za-z]:[\\\\\\/]/', (string) $out) ? $out : getcwd() . DIRECTORY_SEPARATOR . $out;
$htmlAbs = preg_match('/^[A-Za-z]:[\\\\\\/]/', $htmlPath) ? $htmlPath : getcwd() . DIRECTORY_SEPARATOR . $htmlPath;

$cmd = '"' . $chrome . '" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1'
    . ' --no-first-run --user-data-dir="C:/Users/Alex/AppData/Local/Temp/opencode/chrome-profile"'
    . ' --screenshot="' . $outAbs . '" --window-size="' . $imgW . ',' . $height . '"'
    . ' --default-background-color=FFEEF1F5'
    . ' "file:///' . str_replace('\\', '/', $htmlAbs) . '" 2>&1';
exec($cmd, $output, $rc);
unset($output);

if (!is_file($outAbs)) {
    fwrite(STDERR, "chrome failed (rc={$rc}) for {$outAbs}\n");
    exit(1);
}
echo 'PNG ' . $outAbs . ' ' . $imgW . 'x' . $height . PHP_EOL;
