<?php

declare(strict_types=1);

/**
 * Minimal DOCX -> plain text converter (headings, paragraphs, tables) via DOM.
 *
 * Usage: php docx-to-text.php <document.xml> <out.txt>
 */

$src = $argv[1];
$outPath = $argv[2];

$doc = new DOMDocument();
if (!$doc->load($src)) {
    fwrite(STDERR, "DOM load failed\n");
    exit(1);
}
$wp = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
$xp = new DOMXPath($doc);
$xp->registerNamespace('w', $wp);
$body = $xp->query('//w:body', $doc)->item(0);
if ($body === null) {
    fwrite(STDERR, "no body\n");
    exit(1);
}

function paraText(DOMElement $p): string
{
    $text = '';
    foreach ($p->childNodes as $cn) {
        if ($cn instanceof DOMElement) {
            $tag = $cn->localName;
            if ($tag === 't') {
                $text .= $cn->textContent;
            } elseif ($tag === 'tab') {
                $text .= "\t";
            } elseif ($tag === 'br') {
                $text .= "\n";
            }
        }
    }

    // fallback: gather all descendant text
    if (trim($text) === '') {
        $text = $p->textContent;
    }

    return trim($text);
}

function styleName(DOMElement $p): string
{
    foreach ($p->childNodes as $cn) {
        if ($cn instanceof DOMElement && $cn->localName === 'pPr') {
            foreach ($cn->childNodes as $gc) {
                if ($gc instanceof DOMElement && $gc->localName === 'pStyle') {
                    $st = $gc->getAttribute('val');

                    return $st === '' ? 'Normal' : $st;
                }
            }
        }
    }

    return 'Normal';
}

function styleLevel(string $style): int
{
    $map = ['Heading1' => 1, 'Heading2' => 2, 'Heading3' => 3, 'Heading4' => 4, 'Heading5' => 5, 'Heading6' => 6];
    if (isset($map[$style])) {
        return $map[$style];
    }

    if (str_starts_with($style, 'Heading')) {
        return (int) substr($style, 8);
    }

    return 0;
}

$lines = [];
$blocks = [];
foreach ($body->childNodes as $child) {
    if (!$child instanceof DOMElement) {
        continue;
    }
    $name = $child->localName;
    if ($name === 'p') {
        $blocks[] = ['type' => 'p', 'style' => styleName($child), 'text' => paraText($child)];
    } elseif ($name === 'tbl') {
        $rows = [];
        foreach ($child->childNodes as $trn) {
            if (!$trn instanceof DOMElement || $trn->localName !== 'tr') {
                continue;
            }
            $row = [];
            foreach ($trn->childNodes as $tcn) {
                if (!$tcn instanceof DOMElement || $tcn->localName !== 'tc') {
                    continue;
                }
                $cell = '';
                foreach ($tcn->childNodes as $pn) {
                    if ($pn instanceof DOMElement && $pn->localName === 'p') {
                        $cell .= paraText($pn) . ' | ';
                    }
                }
                $row[] = trim($cell, ' |');
            }
            $rows[] = $row;
        }
        $blocks[] = ['type' => 'tbl', 'rows' => $rows];
    }
}

foreach ($blocks as $b) {
    if ($b['type'] === 'p') {
        $lvl = styleLevel($b['style']);
        if ($lvl > 0) {
            $lines[] = str_repeat('#', $lvl) . ' ' . $b['text'];
        } else {
            $lines[] = $b['text'];
        }
    } else {
        $lines[] = '';
        foreach ($b['rows'] as $r) {
            $lines[] = '- ' . implode(' | ', $r);
        }
    }
}

file_put_contents($outPath, implode("\n", $lines) . "\n");
echo "ok\n";
