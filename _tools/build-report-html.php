<?php

declare(strict_types=1);

/**
 * Build a print-ready report-labN.html from labN/REPORT.md.
 *
 * Usage: php build-report-html.php 6
 */
$root = dirname(__DIR__);
$lab = isset($argv[1]) ? (int) $argv[1] : 6;
$mdFile = $root.'/lab'.$lab.'/REPORT.md';

if (! is_file($mdFile)) {
    fwrite(STDERR, "Missing {$mdFile}\n");
    exit(1);
}

$md = file_get_contents($mdFile);
$lines = preg_split('/\r\n|\n|\r/', $md) ?: [];

/* ------------------------------------------------------------------ meta */

$title = 'Звіт з лабораторної роботи №'.$lab;
$meta = [];
$bodyStart = 0;

foreach ($lines as $i => $line) {
    if (preg_match('/^#\s+(.+)$/', $line, $m)) {
        $title = trim($m[1]);

        continue;
    }
    if (preg_match('/^\*\*(.+?):\*\*\s*(.+)$/u', $line, $m)) {
        $meta[trim($m[1])] = trim($m[2]);

        continue;
    }
    if (trim($line) === '---') {
        $bodyStart = $i + 1;
        break;
    }
}

$body = implode("\n", array_slice($lines, $bodyStart));

/* -------------------------------------------------------------- sections */

$sections = [];
$current = null;
$preamble = [];

foreach (preg_split('/\r\n|\n|\r/', $body) ?: [] as $line) {
    if (preg_match('/^##\s+(.+)$/', $line, $m)) {
        if ($current !== null) {
            $sections[] = $current;
        }
        $rawTitle = trim($m[1]);
        $current = [
            'id' => slug($rawTitle),
            'title' => $rawTitle,
            'lines' => [],
        ];

        continue;
    }
    if ($current === null) {
        $preamble[] = $line;
    } else {
        $current['lines'][] = $line;
    }
}
if ($current !== null) {
    $sections[] = $current;
}

/* ------------------------------------------------------------------ html */

$toc = '';
foreach ($sections as $sec) {
    $toc .= '<li><a href="#'.$sec['id'].'">'.e($sec['title'])."</a></li>\n";
}

$metaHtml = '';
foreach ($meta as $key => $value) {
    $metaHtml .= '<tr><th>'.e($key).'</th><td>'.inlineMd($value)."</td></tr>\n";
}

$main = '';
if (trim(implode("\n", $preamble)) !== '') {
    $main .= '<section class="chapter intro">'."\n".convertBlocks($preamble)."</section>\n";
}
foreach ($sections as $sec) {
    $main .= '<section class="chapter" id="'.$sec['id'].'">'."\n";
    $main .= '<h2>'.e($sec['title'])."</h2>\n";
    $main .= convertBlocks($sec['lines']);
    $main .= "</section>\n";
}

$html = <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title}</title>
<style>
:root {
  --ink: #1c2330;
  --muted: #5b6474;
  --line: #d8dde6;
  --accent: #2a4f8f;
  --soft: #f4f6fa;
  --code: #f7f4ec;
}
* { box-sizing: border-box; }
body {
  margin: 0;
  color: var(--ink);
  background: #e9edf3;
  font: 15px/1.62 "Segoe UI", "Helvetica Neue", Arial, sans-serif;
}
.hero {
  background: linear-gradient(135deg, #223a66, #2a4f8f 55%, #3a6bb5);
  color: #fff;
  padding: 38px 24px 30px;
}
.hero-in { max-width: 980px; margin: 0 auto; }
.eyebrow { margin: 0 0 8px; opacity: .8; letter-spacing: .08em; text-transform: uppercase; font-size: 12px; }
.hero h1 { margin: 0 0 14px; font-size: 30px; line-height: 1.25; }
.hero table { border-collapse: collapse; font-size: 14px; }
.hero th { text-align: left; color: #cfe0ff; font-weight: 600; padding: 4px 18px 4px 0; white-space: nowrap; vertical-align: top; }
.hero td { padding: 4px 0; color: #fff; }
.hero a { color: #fff; text-decoration-color: rgba(255,255,255,.45); }
.wrap { max-width: 1040px; margin: 26px auto 60px; padding: 0 18px; display: grid; grid-template-columns: 250px 1fr; gap: 26px; align-items: start; }
.toc {
  position: sticky; top: 18px; background: #fff; border: 1px solid var(--line);
  border-radius: 12px; padding: 18px 18px 14px; max-height: calc(100vh - 36px); overflow: auto;
}
.toc h2 { margin: 0 0 10px; font-size: 13px; text-transform: uppercase; letter-spacing: .09em; color: var(--muted); }
.toc ol { margin: 0; padding-left: 18px; font-size: 13.5px; }
.toc li { margin: 5px 0; }
.toc a { color: var(--ink); text-decoration: none; }
.toc a:hover { color: var(--accent); text-decoration: underline; }
main { min-width: 0; }
.chapter {
  background: #fff; border: 1px solid var(--line); border-radius: 12px;
  padding: 26px 30px 22px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(28,35,48,.04);
}
.chapter h2 { margin: 0 0 16px; font-size: 22px; line-height: 1.3; color: #17305c; padding-bottom: 10px; border-bottom: 1px solid var(--line); }
.chapter h3 { margin: 26px 0 10px; font-size: 17px; color: #1e3d72; }
.chapter h4 { margin: 20px 0 8px; font-size: 15px; color: #1e3d72; }
p { margin: 10px 0; }
a { color: var(--accent); }
hr { border: 0; border-top: 1px solid var(--line); margin: 20px 0; }
blockquote {
  margin: 14px 0; padding: 10px 16px; background: #fff8e6;
  border-left: 4px solid #d9a520; border-radius: 0 8px 8px 0;
}
blockquote p { margin: 0; }
code { background: var(--code); border: 1px solid #e7e0cf; border-radius: 4px; padding: 1px 5px; font: 13px/1.5 Consolas, "Cascadia Mono", monospace; }
pre { background: #1f2530; color: #e8edf5; border-radius: 10px; padding: 14px 16px; overflow: auto; }
pre code { background: none; border: 0; padding: 0; color: inherit; font-size: 12.5px; line-height: 1.55; }
table { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 13.5px; }
th, td { border: 1px solid var(--line); padding: 7px 9px; vertical-align: top; text-align: left; }
th { background: var(--soft); color: #26344b; }
tbody tr:nth-child(even) td { background: #fbfcfe; }
ul, ol { margin: 10px 0; padding-left: 24px; }
li { margin: 4px 0; }
figure { margin: 18px 0 22px; text-align: center; page-break-inside: avoid; }
figure img {
  max-width: 100%; height: auto; border: 1px solid var(--line); border-radius: 8px;
  box-shadow: 0 4px 14px rgba(24,34,54,.10); background: #fff;
}
figcaption { margin-top: 8px; font-size: 12.5px; color: var(--muted); }
.foot { max-width: 1040px; margin: 0 auto 40px; padding: 0 18px; color: var(--muted); font-size: 12px; text-align: center; }

@page { size: A4; margin: 14mm 12mm; }
@media print {
  body { background: #fff; font-size: 11pt; }
  .hero { padding: 0 0 14px; background: none; color: var(--ink); border-bottom: 2px solid var(--accent); }
  .hero h1 { font-size: 20pt; }
  .hero table, .hero th, .hero td, .hero a { color: var(--ink); }
  .hero th { color: var(--muted); }
  .wrap { display: block; max-width: none; margin: 0; padding: 0; }
  .toc { position: static; max-height: none; border: 0; padding: 0 0 10px; page-break-after: always; }
  .toc h2 { font-size: 12pt; }
  .toc ol { font-size: 11pt; }
  .chapter { border: 0; box-shadow: none; border-radius: 0; padding: 0; margin: 0 0 14mm; page-break-before: always; }
  .chapter.intro { page-break-before: auto; }
  .chapter h2 { font-size: 15pt; }
  .chapter h3 { font-size: 12.5pt; }
  pre { white-space: pre-wrap; word-break: break-word; }
  table { font-size: 9.5pt; }
  figure img { max-height: 235mm; }
  a { color: inherit; text-decoration: none; }
  .foot { display: none; }
}
@media (max-width: 900px) {
  .wrap { display: block; }
  .toc { position: static; max-height: none; margin-bottom: 18px; }
}
</style>
</head>
<body>

<header class="hero">
  <div class="hero-in">
    <p class="eyebrow">Лабораторна робота №{$lab} · Звіт</p>
    <h1>{$title}</h1>
    <table>
{$metaHtml}    </table>
  </div>
</header>

<div class="wrap">
  <aside class="toc">
    <h2>Зміст</h2>
    <ol>
{$toc}    </ol>
  </aside>
  <main>
{$main}  </main>
</div>

<p class="foot">HTML-версія звіту згенерована з <code>lab{$lab}/REPORT.md</code>. Для PDF: відкрити у Chrome → Друк → Зберегти як PDF (A4).</p>
</body>
</html>

HTML;

$outFile = $root.'/lab'.$lab.'/report-lab'.$lab.'.html';
file_put_contents($outFile, $html);
echo 'Built '.$outFile.' ('.strlen($html)." bytes)\n";

/* --------------------------------------------------------------- helpers */

function slug(string $title): string
{
    $s = mb_strtolower($title, 'UTF-8');
    $s = preg_replace('/[\s_]+/u', '-', $s) ?? $s;
    $s = preg_replace('/[^\p{L}\p{N}-]/u', '', $s) ?? $s;
    $s = preg_replace('/-+/', '-', $s) ?? $s;

    return trim($s, '-') ?: 'section';
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function inlineMd(string $text): string
{
    $text = e($text);
    $text = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/`([^`]+)`/u', '<code>$1</code>', $text) ?? $text;
    $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/u', '<a href="$2">$1</a>', $text) ?? $text;

    return $text;
}

/**
 * @param  list<string>  $lines
 */
function convertBlocks(array $lines): string
{
    $html = '';
    $i = 0;
    $n = count($lines);

    while ($i < $n) {
        $line = $lines[$i];
        $trim = trim($line);

        if ($trim === '') {
            $i++;

            continue;
        }

        if (preg_match('/^```(\w*)$/', $line)) {
            $code = [];
            $i++;
            while ($i < $n && ! preg_match('/^```/', $lines[$i])) {
                $code[] = $lines[$i];
                $i++;
            }
            $i++;
            $html .= '<pre><code>'.e(implode("\n", $code))."</code></pre>\n";

            continue;
        }

        if (preg_match('/^!\[([^\]]*)\]\(([^)]+)\)\s*$/', $line, $m)) {
            $alt = $m[1] !== '' ? $m[1] : 'Скріншот';
            $src = $m[2];
            $html .= '<figure><img src="'.e($src).'" alt="'.e($alt).'">'
                .'<figcaption>'.inlineMd($alt)."</figcaption></figure>\n";
            $i++;

            continue;
        }

        if (preg_match('/^###\s+(.+)$/', $line, $m)) {
            $html .= '<h3>'.inlineMd($m[1])."</h3>\n";
            $i++;

            continue;
        }

        if (preg_match('/^####\s+(.+)$/', $line, $m)) {
            $html .= '<h4>'.inlineMd($m[1])."</h4>\n";
            $i++;

            continue;
        }

        if ($trim === '---') {
            $html .= "<hr>\n";
            $i++;

            continue;
        }

        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $quote = [$m[1]];
            $i++;
            while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $mm)) {
                $quote[] = $mm[1];
                $i++;
            }
            $html .= '<blockquote><p>'.inlineMd(implode(' ', $quote))."</p></blockquote>\n";

            continue;
        }

        if (preg_match('/^\|/', $line)) {
            $rows = [];
            while ($i < $n && preg_match('/^\|/', $lines[$i])) {
                $row = trim($lines[$i]);
                $i++;
                if (preg_match('/^\|[\s\-:|]+\|$/', $row)) {
                    continue;
                }
                $rows[] = array_map('trim', explode('|', trim($row, '|')));
            }
            $html .= renderTable($rows);

            continue;
        }

        if (preg_match('/^(\d+)\.\s+(.+)$/', $line, $m)) {
            $items = [];
            while ($i < $n && preg_match('/^(\d+)\.\s+(.+)$/', $lines[$i], $mm)) {
                $items[] = $mm[2];
                $i++;
            }
            $html .= "<ol>\n";
            foreach ($items as $item) {
                $html .= '<li>'.inlineMd($item)."</li>\n";
            }
            $html .= "</ol>\n";

            continue;
        }

        if (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
            $items = [];
            while ($i < $n && preg_match('/^[-*]\s+(.+)$/', $lines[$i], $mm)) {
                $items[] = $mm[1];
                $i++;
            }
            $html .= "<ul>\n";
            foreach ($items as $item) {
                $html .= '<li>'.inlineMd($item)."</li>\n";
            }
            $html .= "</ul>\n";

            continue;
        }

        // Paragraph: collect until a blank line or a block-level construct.
        $para = [];
        while ($i < $n) {
            $cur = $lines[$i];
            if (trim($cur) === '') {
                break;
            }
            if ($para !== [] && preg_match('/^(```|#{2,4}\s|\||>\s?|\d+\.\s+|[-*]\s+|!\[)/u', $cur)) {
                break;
            }
            $para[] = trim($cur);
            $i++;
        }
        if ($para !== []) {
            $html .= '<p>'.inlineMd(implode(' ', $para))."</p>\n";
        } else {
            $i++;
        }
    }

    return $html;
}

/**
 * @param  list<list<string>>  $rows
 */
function renderTable(array $rows): string
{
    if ($rows === []) {
        return '';
    }
    $head = array_shift($rows);
    $html = '<table><thead><tr>';
    foreach ($head as $cell) {
        $html .= '<th>'.inlineMd($cell).'</th>';
    }
    $html .= "</tr></thead><tbody>\n";
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>'.inlineMd($cell).'</td>';
        }
        $html .= "</tr>\n";
    }
    $html .= "</tbody></table>\n";

    return $html;
}
