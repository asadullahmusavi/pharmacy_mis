<?php

namespace App\Services;

use InvalidArgumentException;

/** Strict identifiers only. A valid checksum is NOT proof of medicine authenticity. */
class Barcode
{
    public static function gtin(string $code): string
    {
        if (!preg_match('/^(?:[0-9]{8}|[0-9]{12}|[0-9]{13}|[0-9]{14})$/D', $code)) {
            throw new InvalidArgumentException('A GTIN must contain 8, 12, 13 or 14 digits. Keep leading zeroes.');
        }
        $sum = 0; $weight = 3;
        for ($i = strlen($code)-2; $i >= 0; $i--) { $sum += (int)$code[$i] * $weight; $weight = 4-$weight; }
        if ((10-$sum%10)%10 !== (int)substr($code,-1)) throw new InvalidArgumentException('Barcode check digit is incorrect. Re-scan the printed barcode.');
        return str_pad($code,14,'0',STR_PAD_LEFT);
    }

    public static function key(string $kind, string $code): string
    {
        if ($kind === 'gtin') return 'G:'.self::gtin($code);
        if ($kind !== 'internal' || !preg_match('~^[A-Za-z0-9][A-Za-z0-9._/-]{0,59}$~D', $code)) {
            throw new InvalidArgumentException('Internal codes must use 1–60 ASCII letters, digits, dots, hyphens, slashes or underscores.');
        }
        return 'I:'.$code;
    }

    /** Supported GS1 subset: (01) GTIN, (17) expiry, (10) lot. Fail closed on unknown AIs. */
    public static function decode(string $raw): array
    {
        $raw = trim($raw," \t\r\n");
        if ($raw === '' || strlen($raw) > 255) throw new InvalidArgumentException('Scan a barcode of at most 255 characters.');
        $gs1 = str_starts_with($raw,'(01)') || preg_match('/^\](?:d2|C1|Q3)/', $raw) || preg_match('/^01[0-9]{14}/', $raw);
        if (!$gs1) {
            if (preg_match('/[\x00-\x1f\x7f]/', $raw)) throw new InvalidArgumentException('Unsupported scanner control characters. Check scanner configuration.');
            return ['code'=>$raw,'gtin'=>preg_match('/^(?:[0-9]{8}|[0-9]{12}|[0-9]{13}|[0-9]{14})$/D',$raw) ? self::gtin($raw) : null,'lot'=>null,'expiry'=>null];
        }
        $data = preg_replace('/^\](?:d2|C1|Q3)/','',$raw);
        $fields = [];
        if (str_starts_with($data,'(')) {
            preg_match_all('/\((\d{2})\)([^()]*)/', $data, $matches, PREG_SET_ORDER);
            if (implode('', array_column($matches,0)) !== $data) throw new InvalidArgumentException('Malformed GS1 element string.');
            foreach ($matches as $m) { if (isset($fields[$m[1]])) throw new InvalidArgumentException('Duplicate GS1 field.'); $fields[$m[1]]=$m[2]; }
        } else {
            while ($data !== '') {
                $ai=substr($data,0,2); $data=substr($data,2);
                if (isset($fields[$ai])) throw new InvalidArgumentException('Duplicate GS1 field.');
                if (in_array($ai,['01','17'],true)) { $length=$ai==='01'?14:6; $value=substr($data,0,$length); $data=substr($data,$length); }
                elseif (in_array($ai,['10','21'],true)) { $parts=explode("\x1d",$data,2); $value=$parts[0]; $data=$parts[1]??''; }
                else throw new InvalidArgumentException('Unsupported GS1 field. Use the registered product barcode.');
                $fields[$ai]=$value;
                $data=ltrim($data,"\x1d");
            }
        }
        foreach (array_keys($fields) as $ai) if (!in_array((string)$ai,['01','10','17','21'],true)) throw new InvalidArgumentException('Unsupported GS1 field.');
        if (isset($fields['21'])) throw new InvalidArgumentException('Serialized packages require a serial-tracking workflow. Use the registered non-serialized product barcode; this system does not authenticate serials.');
        if (!isset($fields['01']) || strlen($fields['01'])!==14) throw new InvalidArgumentException('GS1 requires a 14-digit (01) GTIN.');
        $gtin=self::gtin($fields['01']); $lot=$fields['10']??null; $expiry=null;
        if ($lot!==null && !preg_match('/^[\x21-\x7e]{1,20}$/D',$lot)) throw new InvalidArgumentException('Invalid GS1 lot. A variable-length field must end with the scanner group separator.');
        if (isset($fields['17'])) {
            $v=$fields['17'];
            if (!preg_match('/^[0-9]{6}$/D',$v)) throw new InvalidArgumentException('Invalid GS1 expiry.');
            $year=2000+(int)substr($v,0,2); $month=(int)substr($v,2,2); $day=(int)substr($v,4,2);
            // Reject month-only dates rather than guessing a dispensing cutoff.
            if (!checkdate($month,$day,$year)) throw new InvalidArgumentException('GS1 expiry needs an explicit valid day; month-only dates require manual review.');
            $expiry=sprintf('%04d-%02d-%02d',$year,$month,$day);
        }
        return ['code'=>$fields['01'],'gtin'=>$gtin,'lot'=>$lot,'expiry'=>$expiry];
    }
}
