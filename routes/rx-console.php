<?php

use App\Services\RxFontAssets;
use Illuminate\Support\Facades\Artisan;

Artisan::command('rx:fonts {--check : Verify installed assets without downloading}',function () {
    $failed=false;
    foreach(RxFontAssets::ASSETS as $key=>$asset) {
        try {
            if($this->option('check')) {
                if(!RxFontAssets::installed($key)) throw new RuntimeException('Missing or invalid; run php artisan rx:fonts.');
                $this->info($asset['label'].': verified locally.');
            } else {
                $changed=RxFontAssets::install($key);
                $this->info($asset['label'].($changed?': downloaded and verified.':': already installed and verified.'));
            }
        } catch(Throwable $error) { $failed=true;$this->error($asset['label'].': '.$error->getMessage()); }
    }
    $this->line('Fonts are served by this app, not a CDN. Titr is the FarsiWeb edition; legacy B Titr remains a separate PC font.');
    return $failed?1:0;
});
