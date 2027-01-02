<?php

// No database fixtures. Only CI runs this against disposable downloaded public assets.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\{RxFontAssets,RxTemplates};
use Illuminate\Support\Facades\Http;

if(!app()->environment('testing')) throw new RuntimeException('Run this verification only in an isolated testing environment.');
Http::preventStrayRequests();
foreach(RxFontAssets::ASSETS as $key=>$asset) {
    if(!RxFontAssets::installed($key)) throw new RuntimeException('Font not installed correctly: '.$key);
    if(RxFontAssets::install($key)!==false) throw new RuntimeException('Verified assets should not download again.');
    if(RxFontAssets::validFont('corrupt data',$asset)) throw new RuntimeException('Corruption was not rejected.');
    $design=RxTemplates::validateDesign(array_replace(RxTemplates::preset(),['title_font'=>$key,'body_font'=>$key]));
    if($design['title_font']!==$key) throw new RuntimeException('Font selection was not preserved.');
    echo 'PASS '.$asset['label']." installed, pinned, licensed and reused offline\n";
}
if(RxTemplates::family('titr')===RxTemplates::family('titr_web')) throw new RuntimeException('Legacy B Titr must not be silently replaced.');
echo "PASS local font verification complete\n";
