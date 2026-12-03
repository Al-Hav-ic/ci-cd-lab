<?php

declare(strict_types=1);

/**
 * Status check for all eight lab Word reports.
 * For each docx: unzip fresh, validate XML, count drawings/images,
 * placeholders, headings, paragraphs, tables, captions.
 */

$base = 'C:/Users/Alex/AppData/Local/Temp/opencode/status';
$docs = [
    1 => 'Лабораторна_робота_1_CI-CD.docx',
    2 => 'Лабораторна_робота_2_Проєктування.docx',
    3 => 'Лабораторна_робота_3_Основи_PHP.docx',
    4 => 'Лабораторна_робота_4_ООП_патерни.docx',
    5 => 'Лабораторна_робота_5_Laravel_API.docx',
    6 => 'Лабораторна_робота_6_Eloquent_БД.docx',
    7 => 'Лабораторна_робота_7_Blade_UI.docx',
    8 => 'Лабораторна_робота_8_Sanctum_API.docx',
];

$wp = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

foreach ($docs as $lab => $name) {
    $src = 'D:/PhPLabs/' . $name;
    if (!is_file($src)) {
        echo "lab{$lab}: MISSING FILE ({$name})" . PHP_EOL;
        continue;
    }
    $dir = $base . '/lab' . $lab;
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    // unzip fresh
    $zip = new ZipArchive();
    if ($zip->open($src) !== true) {
        echo "lab{$lab}: ZIP BROKEN" . PHP_EOL;
        continue;
    }
    $zip->extractTo($dir);
    $zip->close();

    $docPath = $dir . '/word/document.xml';
    $doc = new DOMDocument();
    $valid = $doc->load($docPath);
    $docXml = (string) file_get_contents($docPath);

    $drawings = substr_count($docXml, '<w:drawing>');
    $placeholders = substr_count(strip_tags($docXml), 'МІСЦЕ ДЛЯ СКРІНШОТУ');
    $media = glob($dir . '/word/media/*.*') ?: [];
    $mediaBytes = 0;
    foreach ($media as $m) {
        $mediaBytes += filesize($m);
    }

    // count headings via DOM
    $xp = new DOMXPath($doc);
    $xp->registerNamespace('w', $wp);
    $h1 = $xp->query('//w:p[w:pPr/w:pStyle/@w:val="Heading1"]')->length;
    $h2 = $xp->query('//w:p[w:pPr/w:pStyle/@w:val="Heading2"]')->length;
    $h3 = $xp->query('//w:p[w:pPr/w:pStyle/@w:val="Heading3"]')->length;
    $tables = $xp->query('//w:tbl')->length;
    $paras = $xp->query('//w:body//w:p')->length;
    $totalText = mb_strlen(preg_replace('/\s+/u', ' ', strip_tags($docXml)) ?? '');
    $drawRows = substr_count($docXml, 'Рис. ');

    $size = filesize($src);
    echo "lab{$lab}: " . str_pad((string) round($size / 1024), 5, ' ', STR_PAD_LEFT) . "KB"
        . ' xml=' . ($valid ? 'OK' : 'BROKEN')
        . ' h1/h2/h3=' . $h1 . '/' . $h2 . '/' . $h3
        . ' paras=' . $paras
        . ' tables=' . $tables
        . ' images=' . $drawings
        . ' (media ' . count($media) . ' files, ' . round($mediaBytes / 1024) . 'KB)'
        . ' captions=' . $drawRows
        . ' placeholders=' . $placeholders
        . ' textChars=' . $totalText
        . PHP_EOL;
}
