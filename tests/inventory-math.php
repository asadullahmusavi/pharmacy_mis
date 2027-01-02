<?php
require_once __DIR__.'/../app/Services/StockForecast.php';
use App\Services\StockForecast;

$forecastChecks = 0;
function forecastCheck(bool $ok, string $label): void {
    global $forecastChecks;
    if (!$ok) throw new RuntimeException($label);
    $forecastChecks++;
    echo "PASS $label\n";
}
$asOf = new DateTimeImmutable('2027-01-02', new DateTimeZone('Asia/Kabul'));
$lot = fn(int $qty, int $days) => ['stock'=>$qty,'expiry'=>$asOf->modify("+$days days")->format('Y-m-d')];
$run = fn(array $daily, array $lots, int $minimum=0) => StockForecast::calculate($daily,$lots,$minimum,$asOf);
$f = $run(array_fill(0,30,0),[$lot(2,90)],10);
forecastCheck($f['suggested']===8 && $f['coverage']===null,'manual reorder floor without demand');
$f = $run([],[],0);
forecastCheck($f['suggested']===0 && $f['daily_demand']===0.0,'empty history is finite and does not invent demand');
$f = $run(array_fill(0,30,4),[$lot(20,90)]);
forecastCheck($f['target']===56 && $f['suggested']===36 && $f['coverage']===5,'stable demand has a fourteen-day target');
forecastCheck($f['safety_stock']===0 && $f['trend']==='steady','stable demand does not invent variability');
$f = $run(array_fill(0,3,4),[$lot(20,90)]);
forecastCheck($f['daily_demand']===4.0 && $f['observed_days']===3,'new product history is not diluted over thirty days');
forecastCheck($f['safety_stock']===0 && $f['trend']==='limited','short history is explicitly limited');
$rising = $run(array_merge(array_fill(0,23,1),array_fill(0,7,5)),[]);
$steady = $run(array_fill(0,30,1),[]);
forecastCheck($rising['target']>$steady['target'] && $rising['trend']==='rising','recent rising demand influences replenishment');
$falling = $run(array_merge(array_fill(0,23,5),array_fill(0,7,1)),[]);
forecastCheck($falling['trend']==='falling' && $falling['daily_demand']<$rising['daily_demand'],'falling demand is distinguished from rising demand');
$f = $run(array_fill(0,30,2),[$lot(10,0),$lot(20,2),$lot(20,90)]);
forecastCheck($f['stock']===40 && $f['blocked']===10 && $f['physical']===50,'expiry-day stock is blocked, not usable');
forecastCheck($f['expiry_risk']===16 && $f['effective_stock']===24 && $f['suggested']===4,'likely expiry loss is excluded from planning stock');
$a = $run(array_fill(0,30,1),[$lot(10,2),$lot(10,3)]);
$b = $run(array_fill(0,30,1),[$lot(10,3),$lot(10,2)]);
forecastCheck($a===$b && $a['expiry_risk']===17,'FEFO demand capacity is not counted twice');
$a = $run(array_fill(0,30,1),[$lot(10,2)]);
$b = $run(array_fill(0,30,1),[$lot(5,2),$lot(5,2)]);
forecastCheck($a===$b,'splitting same-expiry batches cannot change the advice');
$f = $run(array_fill(0,30,0),[$lot(6,30)]);
forecastCheck($f['no_movement'] && $f['expiry_risk']===6 && $f['suggested']===0,'no-movement stock is flagged without automatic buying');
$f = $run(array_fill(0,29,0),[$lot(6,30)]);
forecastCheck(!$f['no_movement'],'a new product is not labelled thirty-day no-movement');
$f = StockForecast::calculate(array_fill(0,30,2),[],0,$asOf,3,4);
forecastCheck($f['target']===14 && $f['reorder_point']===6,'lead and review assumptions are configurable');
foreach ([[[],[],0,$asOf,0,7],[[NAN],[],0,$asOf,7,7],[[1],[$lot(-1,4)],0,$asOf,7,7],[[1],[['stock'=>2,'expiry'=>'2027-02-31']],0,$asOf,7,7]] as $arguments) {
    try {StockForecast::calculate(...$arguments); throw new RuntimeException('invalid input accepted');}
    catch (InvalidArgumentException $e) {forecastCheck(true,'invalid planning input rejected');}
}
mt_srand(9027);
for ($i=0;$i<500;$i++) {
    $daily = array_map(fn()=>mt_rand(0,40),range(1,30));
    $lots = array_map(fn()=>$lot(mt_rand(0,200),mt_rand(0,100)),range(1,8));
    $f=$run($daily,$lots,mt_rand(0,100));
    if ($f['stock']<0 || $f['blocked']<0 || $f['horizon_risk']>$f['stock'] || $f['effective_stock']<0 || $f['expiry_risk']>$f['expiring_units'] || $f['suggested']!==max(0,$f['target']-$f['effective_stock'])) throw new RuntimeException('Forecast invariant failed');
    shuffle($lots);
    $again=$run($daily,$lots,0);
    if ($again['expiry_risk']!==$f['expiry_risk'] || $again['effective_stock']!==$f['effective_stock']) throw new RuntimeException('Lot-order invariant failed');
}
forecastCheck(true,'500 randomized stock and expiry invariants');
echo "PASS inventory math suite complete: $forecastChecks checks\n";
