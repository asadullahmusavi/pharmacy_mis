<?php
require __DIR__.'/../app/Services/Barcode.php';
use App\Services\Barcode;
$count=0;
function barcodeCheck(bool $ok,string $label): void {global $count;if(!$ok)throw new RuntimeException($label);$count++;echo "PASS $label\n";}
function barcodeReject(string $value,string $label): void {try{Barcode::decode($value);}catch(InvalidArgumentException){barcodeCheck(true,$label);return;}throw new RuntimeException($label);}
barcodeCheck(Barcode::gtin('4006381333931')==='04006381333931','EAN-13 canonical GTIN-14');
barcodeCheck(Barcode::gtin('036000291452')==='00036000291452','UPC-A retains leading zeros');
barcodeCheck(Barcode::gtin('96385074')==='00000096385074','EAN-8 validation');
barcodeCheck(Barcode::gtin('00036000291452')===Barcode::gtin('036000291452'),'equivalent GTIN encodings agree');
barcodeReject('4006381333932','invalid check digit rejected');
barcodeCheck(Barcode::decode('AF-1001')['code']==='AF-1001','internal SKU remains literal');
barcodeCheck(Barcode::key('internal','000123')==='I:000123','internal numeric identifier preserves leading zeroes');
$d=Barcode::decode('(01)04006381333931(17)280101(10)LOT-A');
barcodeCheck($d['gtin']==='04006381333931' && $d['lot']==='LOT-A' && $d['expiry']==='2028-01-01','parenthesized GS1 fields parsed exactly');
$d=Barcode::decode("]d2010400638133393110LOT-A\x1d17280101");
barcodeCheck($d['lot']==='LOT-A' && $d['expiry']==='2028-01-01','scanner GS separator handled');
barcodeCheck(Barcode::decode('01040063813339311728010110LOT-A')['lot']==='LOT-A','unprefixed GS1 scanner output supported');
barcodeReject('(01)04006381333931(17)280200','month-only expiry refused');
barcodeReject('(01)04006381333931(17)280230','impossible expiry refused');
barcodeReject('(01)04006381333931(99)abc','unsupported GS1 field refused');
barcodeReject('(01)04006381333931(01)04006381333931','duplicate GTIN refused');
barcodeReject('(01)04006381333931(21)SN-1','serial tracking is not silently discarded');
barcodeReject("AF-1001\x1d17",'unexpected control code refused');
barcodeReject(str_repeat('A',256),'oversized scan refused');
barcodeCheck(Barcode::decode("AF-1001\r\n")['code']==='AF-1001','scanner Enter suffix trimmed');
for($n=0;$n<500;$n++) {
    $body=str_pad((string)$n,12,'0',STR_PAD_LEFT); $sum=0;
    for($i=0;$i<12;$i++)$sum+=(int)$body[$i]*($i%2?3:1);
    $code=$body.((10-$sum%10)%10);
    if(Barcode::gtin($code)!=='0'.$code)throw new RuntimeException('Generated GTIN mismatch');
}
barcodeCheck(true,'500 deterministic check-digit cases');
echo "PASS barcode suite complete: $count checks\n";
