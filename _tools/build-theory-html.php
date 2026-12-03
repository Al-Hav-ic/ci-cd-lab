<?php

declare(strict_types=1);

/**
 * Build theory-labN.html from labN/THEORY.md (labs 2–7).
 * Lab 1: copies theory-lab1.html from workspace root.
 */
$root = dirname(__DIR__);
$repo = $root.'/ci-cd-lab';
$styleFile = $root.'/theory-lab1.html';

if (! is_file($styleFile)) {
    fwrite(STDERR, "Missing {$styleFile}\n");
    exit(1);
}

$html = file_get_contents($styleFile);
if (! preg_match('/<style>(.*?)<\/style>/s', $html, $m)) {
    fwrite(STDERR, "Cannot extract CSS\n");
    exit(1);
}
$css = $m[1];

$labMeta = require __DIR__.'/theory-meta.php';

foreach ([2, 3, 4, 5, 6, 7, 8] as $n) {
    $mdPath = "{$root}/lab{$n}/THEORY.md";
    if (! is_file($mdPath)) {
        fwrite(STDERR, "Missing {$mdPath}\n");
        exit(1);
    }
    $md = file_get_contents($mdPath);
    $meta = $labMeta[$n];
    $out = buildPage($n, $md, $meta, $css);
    writeTheory($root, $repo, $n, $out);
    echo "Built lab{$n}/theory-lab{$n}.html\n";
}

$lab1Src = $root.'/theory-lab1.html';
foreach ([
    "{$root}/lab1/theory-lab1.html",
    "{$repo}/docs/theory/theory-lab1.html",
] as $dest) {
    $dir = dirname($dest);
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    copy($lab1Src, $dest);
    echo "Copied theory-lab1.html → {$dest}\n";
}

$readme = <<<'MD'
# Теорія до лабораторних (HTML)

Збірник з навігацією за всіма лабораторними: [index.html](index.html)

Гайд по роботі з проєктом (запуск, облікові записи, API, CI/CD): [guide.html](../guide.html)

Канонічні матеріали для перегляду в браузері або на GitHub (Raw / Pages):

| Лаб. | Файл |
|------|------|
| 1 | [theory-lab1.html](theory-lab1.html) |
| 2 | [theory-lab2.html](theory-lab2.html) |
| 3 | [theory-lab3.html](theory-lab3.html) |
| 4 | [theory-lab4.html](theory-lab4.html) |
| 5 | [theory-lab5.html](theory-lab5.html) |
| 6 | [theory-lab6.html](theory-lab6.html) |
| 7 | [theory-lab7.html](theory-lab7.html) |
| 8 | [theory-lab8.html](theory-lab8.html) |

Джерело для лаб. 2–8: `labN/THEORY.md` у робочій теці PhPLabs (генерація — `_tools/build-theory-html.php`). Лаб. 1 — розширений HTML з питаннями та відповідями.

Репозиторій коду: https://github.com/Al-Hav-ic/ci-cd-lab
MD;

file_put_contents("{$repo}/docs/theory/README.md", $readme);
echo "Wrote docs/theory/README.md\n";

function writeTheory(string $root, string $repo, int $n, string $html): void
{
    foreach ([
        "{$root}/lab{$n}/theory-lab{$n}.html",
        "{$repo}/docs/theory/theory-lab{$n}.html",
    ] as $path) {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($path, $html);
    }
}

function buildPage(int $labNum, string $md, array $meta, string $css): string
{
    $sections = parseSections($md);
    $toc = [];
    $main = '';

    foreach ($sections as $sec) {
        if ($sec['id'] === 'zmist' || $sec['title'] === 'Зміст') {
            continue;
        }
        $num = $sec['num'] ?? '';
        $toc[] = ['id' => $sec['id'], 'label' => trim($sec['title'])];
        $main .= '<section class="card" id="'.e($sec['id']).'">'."\n";
        $main .= '<h2>';
        if ($num !== '') {
            $main .= '<span class="num">'.e(str_pad((string) $num, 2, '0', STR_PAD_LEFT)).'</span>';
        }
        $main .= e($sec['title'])."</h2>\n";
        $main .= $sec['body'];
        $main .= "</section>\n";
    }

    $tocHtml = '';
    foreach ($toc as $item) {
        $tocHtml .= '<li><a href="#'.e($item['id']).'">'.inlineMd($item['label'])."</a></li>\n";
    }

    $chips = '';
    foreach ($meta['chips'] as $chip) {
        $chips .= '<span class="chip">'.e($chip).'</span>';
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$meta['pageTitle']}</title>
<style>
{$css}
</style>
</head>
<body>

<header class="hero">
  <div class="hero-in">
    <p class="eyebrow">Лабораторна робота №{$labNum} · Теорія</p>
    <h1>{$meta['heroTitle']}</h1>
    <p>{$meta['heroLead']}</p>
    <div class="chips">{$chips}</div>
  </div>
</header>

<div class="wrap">
  <aside class="toc">
    <h2>Зміст</h2>
    <ol>
{$tocHtml}    </ol>
    <p class="small" style="margin-top:14px">Репозиторій: <a href="https://github.com/Al-Hav-ic/ci-cd-lab">Al-Hav-ic/ci-cd-lab</a></p>
  </aside>

  <main>
{$main}  </main>
</div>

<footer>
  <p>Лабораторна №{$labNum} · HTML-версія теорії · синхронізовано з <code>docs/theory/theory-lab{$labNum}.html</code> у GitHub.</p>
</footer>
<a class="top" href="#" title="Вгору" aria-label="Вгору">↑</a>
</body>
</html>

HTML;
}

/**
 * @return list<array{id:string,title:string,num?:int,body:string}>
 */
function parseSections(string $md): array
{
    $tocIds = parseTocAnchors($md);
    $lines = preg_split('/\r\n|\n|\r/', $md) ?: [];
    $sections = [];
    $current = null;
    $skipUntilSection = true;

    foreach ($lines as $line) {
        if (preg_match('/^#\s+Лабораторна/', $line)) {
            continue;
        }
        if (preg_match('/^\*\*Тема:\*\*/', $line)) {
            continue;
        }
        if (preg_match('/^##\s+(.+)$/', $line, $m)) {
            $titleRaw = trim($m[1]);
            if ($titleRaw === 'Зміст') {
                $skipUntilSection = true;
                if ($current !== null) {
                    $sections[] = $current;
                    $current = null;
                }

                continue;
            }
            if (preg_match('/^(\d+(?:\.\d+)?)\.\s+(.+)$/', $titleRaw, $nm)) {
                $skipUntilSection = false;
                if ($current !== null) {
                    $sections[] = $current;
                }
                $numPart = $nm[1];
                $title = $nm[2];
                $num = (int) explode('.', $numPart)[0];
                $lookup = $numPart.'. '.$title;
                $id = $tocIds[$lookup] ?? githubSlug($numPart, $title);
                $current = ['id' => $id, 'title' => $title, 'num' => $num, 'lines' => []];

                continue;
            }
            if (! $skipUntilSection) {
                if ($current !== null) {
                    $sections[] = $current;
                }
                $current = ['id' => githubSlug('', $titleRaw), 'title' => $titleRaw, 'lines' => []];
            }

            continue;
        }
        if ($skipUntilSection || $current === null) {
            continue;
        }
        if (preg_match('/^\*\*Далі:\*\*/', $line)) {
            $current['lines'][] = $line;
        } else {
            $current['lines'][] = $line;
        }
    }
    if ($current !== null) {
        $sections[] = $current;
    }

    foreach ($sections as &$sec) {
        $sec['body'] = convertLines($sec['lines']);
        unset($sec['lines']);
    }

    return $sections;
}

/**
 * @return array<string, string> "N. Title" => anchor
 */
function parseTocAnchors(string $md): array
{
    $map = [];
    if (! preg_match('/##\s+Зміст\s*\n(.*?)\n---/s', $md, $block)) {
        return $map;
    }
    if (preg_match_all('/^(\d+(?:\.\d+)?)\.\s+\[([^\]]+)\]\(#([^)]+)\)/m', $block[1], $matches, PREG_SET_ORDER)) {
        foreach ($matches as $m) {
            $map[$m[1].'. '.$m[2]] = $m[3];
        }
    }

    return $map;
}

function githubSlug(string $numPart, string $title): string
{
    $s = $numPart !== '' ? $numPart.'. '.$title : $title;
    $s = mb_strtolower($s, 'UTF-8');
    $s = preg_replace('/[\s_]+/u', '-', $s) ?? $s;
    $s = preg_replace('/[^\p{L}\p{N}-]/u', '', $s) ?? $s;
    $s = preg_replace('/-+/', '-', $s) ?? $s;

    return trim($s, '-') ?: 'section';
}

/**
 * @param  list<string>  $lines
 */
function convertLines(array $lines): string
{
    $html = '';
    $inCode = false;
    $codeBuf = [];
    $tableRows = [];
    $inTable = false;

    foreach ($lines as $line) {
        if (preg_match('/^```(\w*)$/', $line)) {
            if (! $inCode) {
                $inCode = true;
                $codeBuf = [];

                continue;
            }
            $inCode = false;
            $html .= '<pre><code>'.e(implode("\n", $codeBuf))."</code></pre>\n";
            $codeBuf = [];

            continue;
        }
        if ($inCode) {
            $codeBuf[] = $line;

            continue;
        }

        if (preg_match('/^\|/', $line)) {
            if (preg_match('/^\|[\s\-:|]+\|$/', $line)) {
                continue;
            }
            $cells = array_map('trim', explode('|', trim($line, '|')));
            $tableRows[] = $cells;
            $inTable = true;

            continue;
        }
        if ($inTable && ! preg_match('/^\|/', $line)) {
            $html .= renderTable($tableRows);
            $tableRows = [];
            $inTable = false;
        }

        if (trim($line) === '---') {
            $html .= "<hr>\n";

            continue;
        }
        if (preg_match('/^>\s+(.*)$/', $line, $m)) {
            $html .= '<blockquote class="note">'.inlineMd($m[1])."</blockquote>\n";

            continue;
        }
        if (preg_match('/^###\s+(.+)$/', $line, $m)) {
            $html .= '<h3>'.inlineMd($m[1])."</h3>\n";

            continue;
        }
        if (preg_match('/^####\s+(.+)$/', $line, $m)) {
            $html .= '<h4>'.inlineMd($m[1])."</h4>\n";

            continue;
        }
        if (preg_match('/^\d+\.\s+(.+)$/', $line, $m)) {
            $html .= '<li>'.inlineMd($m[1])."</li>\n";

            continue;
        }
        if (preg_match('/^-\s+(.+)$/', $line, $m)) {
            $html .= '<li>'.inlineMd($m[1])."</li>\n";

            continue;
        }
        if (trim($line) === '') {
            $html .= "\n";

            continue;
        }
        $html .= renderProseLine($line);
    }
    if ($inTable && $tableRows !== []) {
        $html .= renderTable($tableRows);
    }

    return finalizeBody($html);
}

function finalizeBody(string $body): string
{
    $body = preg_replace_callback('/(?:<li>.*<\/li>\n?)+/s', function ($m) {
        return "<ol>\n".$m[0]."</ol>\n";
    }, $body) ?? $body;
    $body = preg_replace_callback('/(<li>.*<\/li>\n?)+/s', function ($m) {
        if (str_contains($m[0], '<ol>')) {
            return $m[0];
        }

        return "<ul>\n".$m[0]."</ul>\n";
    }, $body) ?? $body;
    $body = preg_replace("/\n{3,}/", "\n\n", $body) ?? $body;
    $parts = preg_split("/\n\n+/", trim($body)) ?: [];
    $html = '';
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (str_starts_with($part, '<')) {
            $html .= $part."\n";

            continue;
        }
        $html .= '<p>'.inlineMd($part)."</p>\n";
    }

    return $html;
}

function renderProseLine(string $line): string
{
    if (trim($line) === '') {
        return "\n";
    }
    if (str_starts_with(trim($line), '<')) {
        return $line."\n";
    }

    return inlineMd($line)."\n";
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
    $html = '<div class="tw"><table><thead><tr>';
    foreach ($head as $cell) {
        $html .= '<th>'.inlineMd($cell).'</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $cell) {
            $html .= '<td>'.inlineMd($cell).'</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';

    return $html."\n";
}

function inlineMd(string $text): string
{
    $text = e($text);
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text) ?? $text;
    $text = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2">$1</a>', $text) ?? $text;

    return $text;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
