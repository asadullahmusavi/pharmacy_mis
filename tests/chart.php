<?php

use App\Services\SalesChart;
use Carbon\CarbonImmutable;

require __DIR__.'/../vendor/autoload.php';

function checkChart(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException($message);
    }
    echo "PASS $message\n";
}

$end = CarbonImmutable::parse('2027-01-01', 'Asia/Kabul');
foreach ([7, 14, 30] as $length) {
    $days = collect(range($length - 1, 0))->map(fn ($offset) => $end->subDays($offset));
    $empty = SalesChart::series($days, collect());
    checkChart($empty['top'] > 0 && $empty['now']->sum() === 0 && $empty['before']->sum() === 0, "Empty $length-day chart");
    $daily = collect([
        $end->toDateString() => (object) ['revenue' => 111, 'orders' => 2],
        $end->subDays($length - 1)->toDateString() => (object) ['revenue' => 50, 'orders' => 1],
        $end->subDays($length)->toDateString() => (object) ['revenue' => 4500, 'orders' => 30],
        $end->subDays($length * 2 - 1)->toDateString() => (object) ['revenue' => 300, 'orders' => 3],
    ]);
    $series = SalesChart::series($days, $daily);
    checkChart($series['now']->sum() === 161 && $series['before']->sum() === 4800
        && $series['before']->last() === 4500 && $series['top'] >= 4500
        && $series['now']->count() === $length && $series['now'][1] === 0,
        "$length-day comparison boundaries, missing dates and shared scale");
}
