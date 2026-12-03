<?php

declare(strict_types=1);

/**
 * Build a .docx (Word) file from a Markdown report, reusing the structure of an existing docx package.
 *
 * Usage: php build-docx-from-md.php <md-file> <out.docx> <core-title>
 */

$mdFile = $argv[1];
$out = $argv[2];
$coreTitle = $argv[3];
$templateDir = rtrim($argv[4] ?? 'C:/Users/Alex/AppData/Local/Temp/opencode/docx3', '/') . '/';

$md = file_get_contents($mdFile);
if ($md === false) {
    fwrite(STDERR, "cannot read md\n");
    exit(1);
}
$lines = preg_split('/\r\n|\n|\r/', $md) ?: [];
$n = count($lines);

/* ------------------------------------------------------------------ parse */

$blocks = [];
$i = 0;
while ($i < $n) {
    $line = (string) $lines[$i];

    if (str_starts_with($line, '```')) {
        $lang = trim(substr($line, 3));
        $i++;
        $code = '';
        while ($i < $n && !str_starts_with((string) $lines[$i], '```')) {
            $code .= (string) $lines[$i] . "\n";
            $i++;
        }
        if ($i < $n) {
            $i++;
        }
        $blocks[] = ['type' => 'code', 'lang' => $lang, 'text' => $code];
        continue;
    }

    if (preg_match('/^(#+)\s+(.*)$/', $line, $m)) {
        $lvl = strlen($m[1]);
        $blocks[] = ['type' => 'h', 'level' => $lvl, 'text' => stripMdInline($m[2])];
        $i++;
        continue;
    }

    if (str_starts_with($line, '|')) {
        $rows = [];
        $i2 = $i;
        while ($i2 < $n && str_starts_with((string) $lines[$i2], '|')) {
            $cells = [];
            foreach (explode('|', (string) $lines[$i2]) as $cidx => $cell) {
                $cell = trim((string) $cell);
                if ($cidx === 0 && $cell === '') {
                    continue; // optional leading pipe
                }
                $cells[] = $cell;
            }
            // drop empty trailing cell from trailing pipe
            if (end($cells) === '') {
                array_pop($cells);
            }
            $rows[] = $cells;
            $i2++;
        }
        // remove separator row (|---|---|)
        $clean = [];
        foreach ($rows as $r) {
            if ($r === []) {
                continue;
            }
            $isSep = true;
            foreach ($r as $c) {
                if ($c === '' || !preg_match('/^:?-{3,}:?$/', $c)) {
                    $isSep = false;
                    break;
                }
            }
            if ($isSep) {
                continue;
            }
            $clean[] = $r;
        }
        $blocks[] = ['type' => 'table', 'rows' => $clean];
        $i = $i2;
        continue;
    }

    if (trim($line) === '<!-- pagebreak -->') {
        $blocks[] = ['type' => 'pagebreak'];
        $i++;
        continue;
    }

    if (str_starts_with($line, '>')) {
        $q = '';
        $i2 = $i;
        while ($i2 < $n && str_starts_with((string) $lines[$i2], '>')) {
            $q .= trim((string) preg_replace('/^>\s?/', '', (string) $lines[$i2])) . "\n";
            $i2++;
        }
        $blocks[] = ['type' => 'quote', 'text' => trim($q)];
        $i = $i2;
        continue;
    }

    if (preg_match('/^!\[([^\]]*)\]\(([^)\s]+)\)/', $line, $im)) {
        $blocks[] = ['type' => 'image', 'alt' => trim((string) $im[1]), 'path' => trim((string) $im[2])];
        $i++;
        continue;
    }

    if (preg_match('/^[-*+]\s+/', $line)) {
        $items = [];
        $i2 = $i;
        while ($i2 < $n && (preg_match('/^[-*+]\s+/', (string) $lines[$i2]) || ($items !== [] && trim((string) $lines[$i2]) === '' && isset($lines[$i2 + 1]) && preg_match('/^[-*+]\s+/', (string) $lines[$i2 + 1])))) {
            if (preg_match('/^[-*+]\s+(.*)$/', (string) $lines[$i2], $mm)) {
                $items[] = trim($mm[1]);
            }
            $i2++;
        }
        // simplistic: collect consecutive list items
        $items = [];
        $j = $i;
        while ($j < $n && preg_match('/^[-*+]\s+/', (string) $lines[$j])) {
            preg_match('/^[-*+]\s+(.*)$/', (string) $lines[$j], $mm);
            $items[] = trim($mm[1]);
            $j++;
        }
        $blocks[] = ['type' => 'list', 'items' => $items];
        $i = $j;
        continue;
    }

    if (preg_match('/^\d+\.\s+/', $line)) {
        $items = [];
        $j = $i;
        while ($j < $n && preg_match('/^\d+\.\s+(.*)$/', (string) $lines[$j], $mm)) {
            $items[] = trim($mm[1]);
            $j++;
        }
        $blocks[] = ['type' => 'olist', 'items' => $items];
        $i = $j;
        continue;
    }

    if (trim($line) === '') {
        $i++;
        continue;
    }

    if (preg_match('/^-+$/', $line)) {
        $i++;
        continue;
    }

    // paragraph: gather until blank line / new block
    $buf = '';
    while ($i < $n) {
        $l = (string) $lines[$i];
        if (trim($l) === '') {
            break;
        }
        if (str_starts_with($l, '```') || str_starts_with($l, '#') || str_starts_with($l, '|') || str_starts_with($l, '>') || str_starts_with($l, '![') || preg_match('/^[-*+]\s+/', $l) || preg_match('/^-+$/', $l)) {
            break;
        }
        $buf .= trim($l) . ' ';
        $i++;
    }
    if (trim($buf) !== '') {
        $blocks[] = ['type' => 'p', 'text' => trim($buf)];
    }
}

/* ------------------------------------------------------------- xml utils */

function escXml(string $t): string
{
    return htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
}

function inlineRuns(string $text, array $base): string
{
    $text = stripMdInline($text);
    $runs = '';
    $parts = preg_split('/(`[^`]+`|\*\*[^*]+\*\*|\*[^*]+\*)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $curBold = false;
    $curItalic = false;
    $curCode = false;
    $buf = '';
    $flush = function () use (&$buf, &$runs, $base, &$curBold, &$curItalic, &$curCode): void {
        if ($buf === '') {
            return;
        }
        $r = '<w:r><w:rPr>';
        $font = $curCode ? 'Courier New' : 'Times New Roman';
        $r .= '<w:rFonts w:ascii="' . $font . '" w:cs="' . $font . '" w:eastAsia="' . $font . '" w:hAnsi="' . $font . '"/>';
        if ($curBold) {
            $r .= '<w:b/><w:bCs/>';
        }
        if ($curItalic) {
            $r .= '<w:i/><w:iCs/>';
        }
        $sz = $curCode ? 20 : 28;
        $r .= '<w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/>';
        if ($curCode) {
            $r .= '<w:color w:val="000000"/>';
        }
        $r .= '</w:rPr><w:t xml:space="preserve">' . escXml($buf) . '</w:t></w:r>';
        $runs .= $r;
        $buf = '';
    };

    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        if (preg_match('/^`([^`]+)`$/', $part, $m)) {
            $flush();
            $curBold = false;
            $curItalic = false;
            $curCode = true;
            $buf = $m[1];
            continue;
        }
        if (preg_match('/^\*\*([^*]+)\*\*$/', $part, $m)) {
            $flush();
            $curBold = true;
            $curItalic = false;
            $curCode = false;
            $buf = $m[1];
            continue;
        }
        if (preg_match('/^\*([^*]+)\*$/', $part, $m)) {
            $flush();
            $curBold = false;
            $curItalic = true;
            $curCode = false;
            $buf = $m[1];
            continue;
        }
        $flush();
        $curBold = false;
        $curItalic = false;
        $curCode = false;
        $buf = $part;
    }
    $flush();

    if ($runs === '') {
        $runs = '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="28"/><w:szCs w:val="28"/></w:rPr><w:t xml:space="preserve">' . escXml($text) . '</w:t></w:r>';
    }

    return $runs;
}

function makeParagraph(string $text, array $o): string
{
    $pPr = '';
    if (!empty($o['style'])) {
        $pPr .= '<w:pStyle w:val="' . $o['style'] . '"/><w:keepNext/>';
    }
    if (!empty($o['indent'])) {
        $pPr .= '<w:ind w:firstLine="709"/>';
    }
    if (!empty($o['align'])) {
        $pPr .= '<w:jc w:val="' . $o['align'] . '"/>';
    }
    if ($pPr !== '') {
        $pPr = '<w:pPr>' . $pPr . '</w:pPr>';
    }
    $run = '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="28"/><w:szCs w:val="28"/></w:rPr>' . inlineRuns($text, $o) . '</w:r>';

    return '<w:p>' . $pPr . $run . '</w:p>';
}

function makeHeading(int $lvl, string $text): string
{
    $styleId = 'Heading' . $lvl;
    $sz = 28;
    $color = '000000';
    $align = 'left';
    if ($lvl === 1) {
        $sz = 28;
        $color = '000000';
        $align = 'center';
    }
    if ($lvl === 2) {
        $sz = 28;
        $color = '000000';
        $align = 'left';
    }
    if ($lvl === 3) {
        $sz = 24;
        $color = '1F4D78';
        $align = 'left';
    }
    $pPr = '<w:pPr><w:pStyle w:val="' . $styleId . '"/><w:keepNext/>';
    if ($lvl >= 2) {
        $pPr .= '<w:ind w:firstLine="709"/>';
    }
    if ($lvl === 1) {
        $pPr .= '<w:jc w:val="center"/>';
    }
    $pPr .= '</w:pPr>';
    $run = '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:bCs/><w:color w:val="' . $color . '"/><w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/></w:rPr><w:t xml:space="preserve">' . escXml($text) . '</w:t></w:r>';
    return '<w:p>' . $pPr . $run . '</w:p>';
}

function makeTable(array $rows): string
{
    $cols = 0;
    foreach ($rows as $r) {
        $cols = max($cols, count($r));
    }
    $widths = [];
    $total = 9638;
    if ($cols > 0) {
        $base = intdiv($total, $cols);
        $rem = $total - $base * $cols;
        $w = [];
        for ($c = 0; $c < $cols; $c++) {
            $w[] = $base + ($c < $rem ? 1 : 0);
        }
        $widths = $w;
    }
    $grid = '<w:tblGrid>';
    foreach ($widths as $wd) {
        $grid .= '<w:gridCol w:w="' . $wd . '"/>';
    }
    $grid .= '</w:tblGrid>';

    $xml = '<w:tbl><w:tblPr><w:tblW w:type="dxa" w:w="9638"/><w:tblBorders><w:top w:val="single" w:color="auto" w:sz="4"/><w:left w:val="single" w:color="auto" w:sz="4"/><w:bottom w:val="single" w:color="auto" w:sz="4"/><w:right w:val="single" w:color="auto" w:sz="4"/><w:insideH w:val="single" w:color="auto" w:sz="4"/><w:insideV w:val="single" w:color="auto" w:sz="4"/></w:tblBorders></w:tblPr>';
    $xml .= $grid;
    $firstRow = true;
    foreach ($rows as $r) {
        $xml .= '<w:tr>';
        if ($firstRow) {
            $xml .= '<w:trPr><w:cantSplit/><w:tblHeader/></w:trPr>';
            $firstRow = false;
        } else {
            $xml .= '<w:trPr><w:cantSplit/></w:trPr>';
        }
        $idx = 0;
        foreach ($r as $c) {
            $w = ($widths !== [] && $idx < count($widths)) ? $widths[$idx] : 4000;
            $xml .= '<w:tc><w:tcPr><w:tcW w:type="dxa" w:w="' . $w . '"/></w:tcPr><w:p><w:pPr><w:jc w:val="left"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>' . inlineRuns((string) $c, ['sz' => 24]) . '</w:r></w:p></w:tc>';
            $idx++;
        }
        $xml .= '</w:tr>';
    }
    $xml .= '</w:tbl>';

    return $xml;
}

function stripMdInline(string $t): string
{
    $t = preg_replace('/`([^`]+)`/', '$1', $t) ?? $t;
    $t = preg_replace('/\*\*([^*]+)\*\*/', '$1', $t) ?? $t;
    $t = preg_replace('/\*([^*]+)\*/', '$1', $t) ?? $t;
    $t = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $t) ?? $t;
    return trim($t);
}

function makeCode(string $text): string
{
    $pPr = '<w:pPr><w:spacing w:before="120" w:after="120" w:line="276"/></w:pPr>';
    $runs = '';
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
    $first = true;
    foreach ($lines as $ln) {
        if (!$first) {
            $runs .= '<w:br/>';
        }
        $first = false;
        $r = '<w:r><w:rPr><w:rFonts w:ascii="Courier New" w:cs="Courier New" w:eastAsia="Courier New" w:hAnsi="Courier New"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr><w:t xml:space="preserve">' . escXml(rtrim($ln)) . '</w:t></w:r>';
        $runs .= $r;
    }
    return '<w:p>' . $pPr . $runs . '</w:p>';
}

function makeCaption(string $text): string
{
    return '<w:p><w:pPr><w:spacing w:after="160"/><w:jc w:val="center"/></w:pPr>'
        . '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:i/><w:iCs/><w:color w:val="595959"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr><w:t xml:space="preserve">' . escXml($text) . '</w:t></w:r></w:p>';
}

function makeImagePlaceholder(string $alt, string $path): string
{
    $label = $alt !== '' ? $alt : $path;
    return '<w:p><w:pPr><w:spacing w:before="120" w:after="120"/><w:jc w:val="center"/></w:pPr>'
        . '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman"/><w:b/><w:bCs/><w:color w:val="808080"/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr><w:t xml:space="preserve">[ МІСЦЕ ДЛЯ СКРІНШОТУ: ' . escXml($label) . ' — ' . escXml($path) . ' ]</w:t></w:r></w:p>';
}

function makeImageParagraph(int $cx, int $cy, int $seq, string $rid): string
{
    $idAttr = (string) $seq;
    $xml = '<w:p><w:pPr><w:keepNext/><w:spacing w:before="120"/><w:jc w:val="center"/></w:pPr><w:r><w:drawing>';
    $xml .= '<wp:inline distT="0" distB="0" distL="0" distR="0">';
    $xml .= '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>';
    $xml .= '<wp:effectExtent l="0" t="0" r="0" b="0"/>';
    $xml .= '<wp:docPr id="' . $idAttr . '" name="Picture ' . $idAttr . '"/>';
    $xml .= '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>';
    $xml .= '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">';
    $xml .= '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">';
    $xml .= '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">';
    $xml .= '<pic:nvPicPr><pic:cNvPr id="' . $idAttr . '" name="image' . $idAttr . '.png"/><pic:cNvPicPr/></pic:nvPicPr>';
    $xml .= '<pic:blipFill><a:blip r:embed="' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>';
    $xml .= '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>';
    $xml .= '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';

    return $xml;
}

function pngSize(string $file): array
{
    $data = @file_get_contents($file);
    if ($data !== false && strlen($data) > 24 && str_starts_with($data, "\x89PNG\r\n\x1a\n")) {
        $w = unpack('N', substr($data, 16, 4))[1];
        $h = unpack('N', substr($data, 20, 4))[1];
        if (is_int($w) && is_int($h) && $w > 0 && $h > 0) {
            return [$w, $h];
        }
    }

    return [800, 400];
}

function resolveImagePath(string $rel, string $mdFile): ?string
{
    if (preg_match('#^[a-zA-Z]:[\\\\/]#', $rel) === 1 || str_starts_with($rel, 'file://')) {
        $cands = [$rel];
    } else {
        $dir = dirname($mdFile);
        $cands = [$dir . '/' . $rel];
        $parent = dirname($dir);
        if ($parent !== $dir) {
            $cands[] = $parent . '/' . $rel;
        }
        $cands[] = dirname(__DIR__) . '/' . $rel;
    }
    foreach ($cands as $c) {
        if (is_file($c)) {
            return $c;
        }
    }

    return null;
}

/* ----------------------------------------------------------------- build */

$bodyXml = '';
$images = [];
$imgRelXml = '';
$imgSeq = 0;
$captionSeq = 0;
$maxCx = 6120130; // 9638 twips in EMU

foreach ($blocks as $b) {
    if ($b['type'] === 'h') {
        $bodyXml .= makeHeading((int) $b['level'], (string) $b['text']);
        $bodyXml .= "\n";
    } elseif ($b['type'] === 'p') {
        $bodyXml .= makeParagraph((string) $b['text'], ['sz' => 28, 'align' => 'left']);
        $bodyXml .= "\n";
    } elseif ($b['type'] === 'pagebreak') {
        $bodyXml .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>' . "\n";
    } elseif ($b['type'] === 'olist') {
        foreach ($b['items'] as $idx => $it) {
            $bodyXml .= makeParagraph(($idx + 1) . '. ' . $it, ['sz' => 28, 'align' => 'left']);
            $bodyXml .= "\n";
        }
    } elseif ($b['type'] === 'quote') {
        $bodyXml .= makeParagraph((string) $b['text'], ['sz' => 28, 'indent' => true, 'align' => 'both']);
        $bodyXml .= "\n";
    } elseif ($b['type'] === 'list') {
        foreach ($b['items'] as $it) {
            $bodyXml .= makeParagraph('• ' . $it, ['sz' => 28, 'align' => 'left']);
            $bodyXml .= "\n";
        }
    } elseif ($b['type'] === 'code') {
        $bodyXml .= makeCode((string) $b['text']);
        $bodyXml .= "\n";
    } elseif ($b['type'] === 'table') {
        $bodyXml .= makeTable($b['rows']);
        $bodyXml .= '<w:p><w:pPr><w:spacing w:before="0" w:after="0"/><w:rPr><w:sz w:val="12"/></w:rPr></w:pPr></w:p>' . "\n";
    } elseif ($b['type'] === 'image') {
        $resolved = resolveImagePath((string) $b['path'], $mdFile);
        if ($resolved === null) {
            $bodyXml .= makeImagePlaceholder((string) $b['alt'], (string) $b['path']);
        } else {
            $imgSeq++;
            $zipName = 'word/media/image' . $imgSeq . '.png';
            $content = file_get_contents($resolved);
            if ($content !== false) {
                $images[$zipName] = $content;
            }
            $rid = 'rIdImg' . $imgSeq;
            $imgRelXml .= '<Relationship Id="' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image' . $imgSeq . '.png"/>';
            [$pw, $ph] = pngSize($resolved);
            $cx = $pw * 9525;
            $cy = $ph * 9525;
            $maxCy = 5760000; // ~6.3 in — вміщується на сторінку разом із підписом
            if ($cx > $maxCx) {
                $cy = (int) round($cy * $maxCx / $cx);
                $cx = $maxCx;
            }
            if ($cy > $maxCy) {
                $cx = (int) round($cx * $maxCy / $cy);
                $cy = $maxCy;
            }
            $bodyXml .= makeImageParagraph($cx, $cy, $imgSeq, $rid);
            $alt = trim((string) $b['alt']);
            if ($alt !== '') {
                $captionSeq++;
                $bodyXml .= makeCaption('Рис. ' . $captionSeq . ' — ' . $alt);
            }
        }
        $bodyXml .= "\n";
    }
}

$src = $templateDir . 'word/document.xml';
$raw = file_get_contents($src);
$firstEnd = strpos($raw, '>');
$secondEnd = strpos($raw, '>', $firstEnd + 1);
$head = substr($raw, 0, $secondEnd + 1);
$rest = substr($raw, $secondEnd + 1);
$bodyStart = strpos($rest, '<w:body>');
$sectStart = strpos($rest, '<w:sectPr>');
$sectPart = substr($rest, $sectStart);
// body content = rest between <w:body> and <w:sectPr>
$bodyContent = substr($rest, strlen('<w:body>'), $sectStart - strlen('<w:body>'));

$newBody = '<w:body>' . $bodyXml . $sectPart;

$documentXml = $head . $newBody;

// validate
$doc = new DOMDocument();
if (!$doc->loadXML($documentXml)) {
    fwrite(STDERR, "INVALID generated document.xml\n");
    exit(1);
}
$newDocXml = $doc->saveXML($doc);

/* ------------------------------------------------------------------ zip */

$files = [];
$files['[Content_Types].xml'] = file_get_contents($templateDir . '[Content_Types].xml');
$files['_rels/.rels'] = file_get_contents($templateDir . '_rels/.rels');
$files['docProps/app.xml'] = file_get_contents($templateDir . 'docProps/app.xml');
$files['docProps/custom.xml'] = file_get_contents($templateDir . 'docProps/custom.xml');
$core = file_get_contents($templateDir . 'docProps/core.xml');
$core = preg_replace('/<dc:title>.*?<\/dc:title>/', '<dc:title>' . escXml($coreTitle) . '</dc:title>', $core) ?? $core;
$files['docProps/core.xml'] = $core;
$files['word/document.xml'] = $newDocXml;
$files['word/styles.xml'] = file_get_contents($templateDir . 'word/styles.xml');
$files['word/numbering.xml'] = file_get_contents($templateDir . 'word/numbering.xml');
$files['word/footnotes.xml'] = file_get_contents($templateDir . 'word/footnotes.xml');
$files['word/endnotes.xml'] = file_get_contents($templateDir . 'word/endnotes.xml');
$files['word/settings.xml'] = file_get_contents($templateDir . 'word/settings.xml');
$files['word/comments.xml'] = file_get_contents($templateDir . 'word/comments.xml');
$files['word/fontTable.xml'] = file_get_contents($templateDir . 'word/fontTable.xml');
$files['word/header1.xml'] = file_get_contents($templateDir . 'word/header1.xml');
$files['word/header2.xml'] = file_get_contents($templateDir . 'word/header2.xml');
$rels = file_get_contents($templateDir . 'word/_rels/document.xml.rels');
if ($rels === false) {
    fwrite(STDERR, "cannot read template rels\n");
    exit(1);
}
if ($imgRelXml !== '') {
    $rels = preg_replace('/<Relationship\b[^>]*Type="[^"]*\/image"[^>]*\/>/', '', $rels) ?? $rels;
    $rels = str_replace('</Relationships>', $imgRelXml . '</Relationships>', $rels);
}
$files['word/_rels/document.xml.rels'] = $rels;
foreach ($images as $name => $content) {
    $files[$name] = $content;
}

$zip = new ZipArchive();
$ok = $zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE);
if ($ok !== true) {
    fwrite(STDERR, "zip open failed\n");
    exit(1);
}
foreach ($files as $name => $content) {
    $zip->addFromString($name, (string) $content);
}
$zip->close();

echo "OK $out\n";
echo "bytes: " . filesize($out) . "\n";
