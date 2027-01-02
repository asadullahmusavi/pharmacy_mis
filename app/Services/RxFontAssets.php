<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Pinned, unmodified open-source fonts. Downloads happen only in the CLI installer. */
class RxFontAssets
{
    public const ASSETS = [
        'vazirmatn'=>[
            'label'=>'Vazirmatn', 'file'=>'Vazirmatn.woff2', 'magic'=>'wOF2',
            'url'=>'https://raw.githubusercontent.com/rastikerdar/vazirmatn/v33.003/fonts/webfonts/Vazirmatn%5Bwght%5D.woff2',
            'git'=>'a501289a85595158570b0c2badcb4608b042e748',
            'license'=>'Vazirmatn-OFL.txt',
            'license_url'=>'https://raw.githubusercontent.com/rastikerdar/vazirmatn/v33.003/OFL.txt',
            'license_marker'=>'SIL OPEN FONT LICENSE',
        ],
        'lalezar'=>[
            'label'=>'Lalezar', 'file'=>'Lalezar.woff2', 'magic'=>'wOF2',
            'url'=>'https://raw.githubusercontent.com/BornaIz/Lalezar/238701c4241f207e92515f845a199be9131c1109/fonts/webfonts/Lalezar-Regular.woff2',
            'git'=>'0f1efb20ea32a41441b08f709e61602b4855055f',
            'license'=>'Lalezar-OFL.txt',
            'license_url'=>'https://raw.githubusercontent.com/BornaIz/Lalezar/238701c4241f207e92515f845a199be9131c1109/OFL.txt',
            'license_git'=>'7f8e10fe7cd444340186b92554c77b8b9e9083dd',
            'license_marker'=>'SIL OPEN FONT LICENSE',
        ],
        'titr_web'=>[
            'label'=>'Titr (FarsiWeb)', 'file'=>'Titr.ttf', 'magic'=>"\x00\x01\x00\x00",
            'url'=>'https://sources.debian.org/data/main/f/fonts-farsiweb/0.4.dfsg-13/titr.ttf',
            'sha256'=>'e542e42a13aec2faccea2aa891886a55265a9af94d2fa5d537a99cb16b36cf9f',
            'license'=>'Titr-GPL.txt',
            'license_url'=>'https://sources.debian.org/data/main/f/fonts-farsiweb/0.4.dfsg-13/COPYING',
            'license_sha256'=>'204d8eff92f95aac4df6c8122bc1505f468f3a901e5a4cc08940e0ede1938994',
            'license_marker'=>'GNU GENERAL PUBLIC LICENSE',
        ],
    ];

    private static function digest(string $bytes, array $asset, string $prefix=''): bool
    {
        if(isset($asset[$prefix.'sha256'])) return hash_equals($asset[$prefix.'sha256'],hash('sha256',$bytes));
        if(isset($asset[$prefix.'git'])) return hash_equals($asset[$prefix.'git'],sha1('blob '.strlen($bytes)."\0".$bytes));
        return true;
    }

    public static function validFont(string $bytes,array $asset): bool
    {
        return strlen($bytes)>1000 && strlen($bytes)<1500000 && substr($bytes,0,4)===$asset['magic'] && self::digest($bytes,$asset);
    }

    public static function installed(string $key): bool
    {
        $asset=self::ASSETS[$key];
        $font=public_path('fonts/rx/'.$asset['file']);
        $license=public_path('fonts/rx/'.$asset['license']);
        if(!is_readable($font)||!is_readable($license)) return false;
        $bytes=file_get_contents($font);$text=file_get_contents($license);
        return $bytes!==false && $text!==false && self::validFont($bytes,$asset)
            && str_contains($text,$asset['license_marker']) && self::digest($text,$asset,'license_');
    }

    public static function status(): array
    {
        return array_combine(array_keys(self::ASSETS),array_map(self::installed(...),array_keys(self::ASSETS)));
    }

    private static function replace(string $path,string $bytes): void
    {
        $tmp=tempnam(dirname($path),'.font-');
        if($tmp===false) throw new RuntimeException('Cannot create a temporary font file.');
        try {
            if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes)) throw new RuntimeException('Cannot write the font asset.');
            if(!rename($tmp,$path)) throw new RuntimeException('Cannot replace the font asset. Check directory permissions.');
            @chmod($path,0644);
        } finally { if(is_file($tmp)) @unlink($tmp); }
    }

    public static function install(string $key): bool
    {
        $asset=self::ASSETS[$key];
        $target=public_path('fonts/rx');
        if(!is_dir($target)&&!mkdir($target,0755,true)&&!is_dir($target)) throw new RuntimeException('Cannot create the local font directory.');
        if(self::installed($key)) return false;
        $bytes=Http::connectTimeout(5)->timeout(25)->get($asset['url'])->throw()->body();
        if(!self::validFont($bytes,$asset)) throw new RuntimeException('Downloaded font failed the pinned integrity check. Nothing was installed.');
        $license=Http::connectTimeout(5)->timeout(25)->get($asset['license_url'])->throw()->body();
        if(!str_contains($license,$asset['license_marker'])||!self::digest($license,$asset,'license_')) throw new RuntimeException('Font licence failed verification. Nothing was installed.');
        self::replace($target.'/'.$asset['license'],$license);
        self::replace($target.'/'.$asset['file'],$bytes);
        self::replace($target.'/'.$asset['label'].'-source.txt',$asset['label']." — unmodified upstream font\n".$asset['url']."\nLicence: ".$asset['license_url']."\n".($key==='titr_web'?"Copyright (c) 2003 Sharif FarsiWeb Inc. GPL-2.0-or-later. This is FarsiWeb Titr, not Borna B Titr. Source: https://deb.debian.org/debian/pool/main/f/fonts-farsiweb/fonts-farsiweb_0.4.dfsg.orig.tar.xz\n":""));
        return true;
    }
}
