<?php

declare(strict_types=1);

foreach (['5' => 'C:/Users/Alex/AppData/Local/Temp/opencode/docx5/word/document.xml', '6' => 'C:/Users/Alex/AppData/Local/Temp/opencode/docx6/word/document.xml'] as $k => $p) {
    $doc = new DOMDocument();
    $ok = $doc->load($p);
    echo 'docx' . $k . ' document.xml load: ' . var_export($ok, true) . PHP_EOL;
    if (!$ok) {
        echo 'ERROR in docx' . $k . PHP_EOL;
    }
}
echo 'DONE' . PHP_EOL;
