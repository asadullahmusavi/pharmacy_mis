<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PrintProfile
{
    public static function current(): array
    {
        return json_decode(DB::table('document_settings')->where('id',1)->value('profile') ?? '{}',true,512,JSON_THROW_ON_ERROR);
    }
    public static function snapshot(): ?string
    {
        $profile=self::current();
        // Do not permanently freeze an unconfigured identity; label such records as legacy at print time.
        return empty($profile['pharmacy_name']) || empty($profile['address']) ? null : json_encode($profile,JSON_THROW_ON_ERROR);
    }
    public static function resolve(?string $snapshot): array { return $snapshot!==null ? json_decode($snapshot,true,512,JSON_THROW_ON_ERROR) : self::current(); }
}
