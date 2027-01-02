<?php

use Illuminate\Support\Facades\{Artisan,Http};

Artisan::command('rx:fonts',function () {
    // Download upstream OFL font on the user's server, then serve locally. Patient pages
    // never contact a font CDN. Git blob hash pins the exact upstream v33.003 binary.
    $target=public_path('fonts/rx');
    if(!is_dir($target) && !mkdir($target,0755,true) && !is_dir($target)) { $this->error('Cannot create font directory.'); return 1; }
    $font=$target.'/Vazirmatn.woff2';
    $valid=static fn($bytes)=>sha1('blob '.strlen($bytes)."\0".$bytes)==='a501289a85595158570b0c2badcb4608b042e748';
    if(is_file($font) && $valid(file_get_contents($font)) && is_file($target.'/OFL.txt')) { $this->info('Vazirmatn is already installed.'); return 0; }
    try {
        $base='https://raw.githubusercontent.com/rastikerdar/vazirmatn/v33.003/';
        $bytes=Http::connectTimeout(5)->timeout(25)->get($base.'fonts/webfonts/Vazirmatn%5Bwght%5D.woff2')->throw()->body();
        if(!$valid($bytes) || substr($bytes,0,4)!=='wOF2') throw new RuntimeException('Font integrity check failed.');
        $license=Http::connectTimeout(5)->timeout(25)->get($base.'OFL.txt')->throw()->body();
        if(!str_contains($license,'SIL OPEN FONT LICENSE')) throw new RuntimeException('The upstream font license could not be verified.');
        file_put_contents($target.'/OFL.txt',$license,LOCK_EX);
        file_put_contents($font,$bytes,LOCK_EX);
        $this->info('Vazirmatn installed locally. No font CDN is used on prescription pages. Titr and other local fonts must be installed on the printing PC.');
        return 0;
    } catch(Throwable $error) { $this->error('Font installation failed: '.$error->getMessage()); return 1; }
});
