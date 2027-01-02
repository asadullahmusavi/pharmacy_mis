<?php

require __DIR__.'/../app/Services/Erp.php';

use App\Services\Erp;

function checkMath(bool $ok, string $name): void
{
    if (! $ok) {
        throw new RuntimeException($name);
    }
}
checkMath(Erp::allocate(101, 1, 2) === 51, 'half-up rounding');
checkMath(Erp::allocate(101, 2, 2) === 101, 'full depletion');
checkMath(Erp::allocate(0, 1, 2) === 0, 'zero-cost stock');
checkMath(Erp::allocate(Erp::MONEY_LIMIT, Erp::QTY_LIMIT, Erp::QTY_LIMIT) === Erp::MONEY_LIMIT, 'maximum bounds');
foreach ([[-1, 1, 1], [1, -1, 1], [1, 2, 1], [1, 0, 0], [Erp::MONEY_LIMIT + 1, 1, 1], [1, 1, Erp::QTY_LIMIT + 1]] as $args) {
    try {
        Erp::allocate(...$args);
        throw new RuntimeException('Invalid allocation accepted.');
    } catch (InvalidArgumentException $e) {
        // Expected rejection.
    }
}
mt_srand(20270102);
for ($i = 0; $i < 10000; $i++) {
    $value = mt_rand(0, 10000000);
    $total = mt_rand(2, 100000);
    $qty = mt_rand(1, $total - 1);
    $part = Erp::allocate($value, $qty, $total);
    checkMath($part === intdiv($value * $qty + intdiv($total, 2), $total), 'integer reference allocation');
    checkMath($part + Erp::allocate($value - $part, $total - $qty, $total - $qty) === $value, 'conservation on final depletion');
}
echo "PASS ERP integer allocation: 10 boundary/rejection cases and 10000 deterministic randomized cases\n";
