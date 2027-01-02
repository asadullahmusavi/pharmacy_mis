<?php

// Regression check for these fixed Chromium-generated fixtures, not a general PDF parser.
// Chromium leaves the page dictionaries uncompressed in the generated test artifacts.
foreach(['barchi-opd','kateb-hospital','noor-eye-clinic'] as $key) {
    $path=__DIR__.'/../prescription-artifacts/'.$key.'-sample.pdf';
    if(!is_file($path)) throw new RuntimeException('Missing sample PDF: '.$key);
    $pdf=file_get_contents($path);
    if(!str_starts_with($pdf,'%PDF-') || preg_match_all('~/Type\s*/Page\b~',$pdf)!==1) {
        throw new RuntimeException('Expected exactly one A4 sample page: '.$key);
    }
    echo "PASS single-page sample PDF: $key\n";
}
