<?php

declare(strict_types=1);

foreach ([4 => 'docx4', 5 => 'docx5', 6 => 'docx6'] as $lab => $dir) {
    $base = 'C:/Users/Alex/AppData/Local/Temp/opencode/' . $dir;
    $doc = file_get_contents($base . '/word/document.xml');
    $rels = file_get_contents($base . '/word/_rels/document.xml.rels');

    $drawings = substr_count((string) $doc, '<w:drawing>');
    $blips = substr_count((string) $doc, '<a:blip r:embed=');
    $relImages = substr_count((string) $rels, 'relationships/image');
    $docPr = substr_count((string) $doc, '<wp:docPr ');

    // unique docPr ids
    preg_match_all('/<wp:docPr id="(\d+)"/', (string) $doc, $m);
    $ids = $m[1];
    $uniqueIds = count(array_unique($ids));

    // rel ids referenced vs declared
    preg_match_all('/r:embed="(rIdImg\d+)"/', (string) $doc, $em);
    preg_match_all('/Id="(rIdImg\d+)"/', (string) $rels, $de);
    $declared = array_unique($de[1]);
    $missing = array_diff(array_unique($em[1]), $declared);

    // media files on disk
    $media = glob($base . '/word/media/*.png');
    $mediaCount = $media === false ? 0 : count($media);

    // XML validity
    $d = new DOMDocument();
    $valid = $d->load($base . '/word/document.xml');

    echo "lab{$lab}: drawings={$drawings} blips={$blips} relImages={$relImages} docPr={$docPr} uniqueIds={$uniqueIds} mediaFiles={$mediaCount} xmlValid=" . var_export((bool) $valid, true);
    echo $missing === [] ? ' relLinks=OK' : ' MISSING_RELS=' . implode(',', $missing);
    echo PHP_EOL;
}
