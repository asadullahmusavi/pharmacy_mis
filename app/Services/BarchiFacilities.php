<?php

namespace App\Services;

/** Public reference information, NOT issuing identities, clinical records or endorsements. */
class BarchiFacilities
{
    public static function all(): array
    {
        return [
            'barchi-opd'=>[
                'name'=>'Barchi National 100-Bed Hospital', 'name_fa'=>'شفاخانه ملی 100 بستر دشت برچی',
                'type'=>'Hospital / OPD', 'address'=>'Dasht-e-Barchi, Kabul, Afghanistan',
                'source'=>'https://moph.gov.af/index.php/en/over-past-year-total-222-successful-surgical-procedures-were-performed-barchi-national-100-bed',
                'publisher'=>'Afghanistan Ministry of Public Health', 'source_date'=>'2026-05-03',
                'note'=>'The ministry reports outpatient (OPD) services. Confirm details against the original document; no telephone or doctor identity is supplied.',
                'example'=>'OPD copy example',
            ],
            'kateb-hospital'=>[
                'name'=>'Kateb Curative Hospital', 'name_fa'=>'شفاخانه معالجوی کاتب',
                'type'=>'Hospital', 'address'=>'Shahid Mazari Road, Haji Nawroz crossroads, west Kabul, Afghanistan',
                'source'=>'https://www.katebhospital.af/About%20Kateb%20Hospital',
                'publisher'=>'Kateb Hospital official website', 'source_date'=>'Undated page',
                'note'=>'Name and location are from the hospital website. No logo, signature, license or prescribing authority is copied.',
                'example'=>'Hospital copy example',
            ],
            'noor-eye-clinic'=>[
                'name'=>'NOOR Dasht-e-Barchi Eye Clinic', 'name_fa'=>'کلینیک چشم نور دشت برچی',
                'type'=>'Specialist clinic — historical reference', 'address'=>'Dasht-e-Barchi, Kabul, Afghanistan',
                'source'=>'https://iam-afghanistan.org/life-as-an-ophthalmologist-in-training/',
                'publisher'=>'International Assistance Mission (IAM)', 'source_date'=>'2020-03-08',
                'note'=>'IAM documents its Barchi satellite clinic in a historical article. Current operation, exact street address and contact details are not confirmed. Check locally before use.',
                'example'=>'Clinic copy example',
            ],
        ];
    }

    public static function find(string $key): array
    {
        $facilities=self::all();
        abort_unless(isset($facilities[$key]),404);
        return $facilities[$key];
    }
}
