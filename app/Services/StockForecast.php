<?php

namespace App\Services;

use DateTimeImmutable;
use InvalidArgumentException;

/** Advisory planning only; never changes physical stock, prices or accounting. */
final class StockForecast
{
    /** Daily quantities must be oldest first and include zero-sale completed days. */
    public static function calculate(array $daily, array $batches, int $minimum, DateTimeImmutable $asOf, int $leadDays = 7, int $reviewDays = 7): array
    {
        if ($minimum < 0 || $leadDays < 1 || $leadDays > 90 || $reviewDays < 1 || $reviewDays > 90) {
            throw new InvalidArgumentException('Invalid inventory planning policy.');
        }
        $daily = array_values(array_slice($daily, -30));
        foreach ($daily as $quantity) {
            if (!is_numeric($quantity) || !is_finite((float) $quantity) || $quantity < 0) {
                throw new InvalidArgumentException('Daily demand must be finite and non-negative.');
            }
        }
        $days = count($daily);
        $sold = (int) array_sum($daily);
        $average = $days ? $sold / $days : 0.0;
        $recent = array_slice($daily, -7);
        $recentAverage = $recent ? array_sum($recent) / count($recent) : 0.0;
        // Weight recent movement, without treating pre-receipt days as zero demand.
        $demand = $days > 7 ? .6 * $recentAverage + .4 * $average : $average;
        $variance = $days > 1 ? array_sum(array_map(fn($q) => ($q - $average) ** 2, $daily)) / ($days - 1) : 0.0;
        // A bounded variability buffer, not a promised statistical service level.
        $buffer = $days >= 7 ? (int) ceil(min(1.28 * sqrt($variance * $leadDays), $demand * 7)) : 0;
        $horizon = $leadDays + $reviewDays;
        $target = max($minimum, (int) ceil($demand * $horizon) + $buffer);
        $trigger = max($minimum, (int) ceil($demand * $leadDays) + $buffer);
        $asOf = $asOf->setTime(0, 0);
        $today = $asOf->format('Y-m-d');
        $usable = 0; $blocked = 0; $expiring = 0; $risk = 0; $riskInHorizon = 0;
        $consumedBefore = 0.0; $nextExpiry = null;
        // Group equal-expiry lots so splitting a receipt cannot change the forecast.
        $lots = [];
        foreach ($batches as $batch) {
            $qty = (int) $batch['stock'];
            $expiry = (string) $batch['expiry'];
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry, $asOf->getTimezone());
            if (!$date || $date->format('Y-m-d') !== $expiry || $qty < 0) {
                throw new InvalidArgumentException('Invalid batch quantity or expiry date.');
            }
            if ($qty === 0) continue;
            if ($expiry <= $today) { $blocked += $qty; continue; }
            $lots[$expiry] = ($lots[$expiry] ?? 0) + $qty;
            $usable += $qty;
        }
        ksort($lots, SORT_STRING);
        foreach ($lots as $expiry => $qty) {
            $nextExpiry ??= $expiry;
            $date = new DateTimeImmutable($expiry, $asOf->getTimezone());
            $daysUntil = (int) $asOf->diff($date)->format('%a');
            // FEFO projection: earlier lots consume demand capacity before later lots.
            $capacity = max(0.0, $daysUntil * $demand - $consumedBefore);
            $expectedUse = min((float) $qty, $capacity);
            $consumedBefore += $expectedUse;
            $loss = max(0, (int) ceil($qty - $expectedUse - 1e-9));
            if ($daysUntil <= 60) { $expiring += $qty; $risk += $loss; }
            if ($daysUntil <= $horizon) $riskInHorizon += $loss;
        }
        $effective = max(0, $usable - $riskInHorizon);
        $suggested = max(0, $target - $effective);
        $coverage = $demand > 0 ? (int) floor($effective / $demand) : null;
        $priority = $usable === 0 ? 'out' : ($effective <= $trigger && $suggested > 0 ? 'urgent' : ($suggested > 0 ? 'reorder' : ($risk > 0 || $blocked > 0 ? 'expiry' : 'ok')));
        $trend = 'limited';
        if ($days >= 14) {
            $previous = array_slice($daily, -14, 7);
            $previousAverage = array_sum($previous) / 7;
            $trend = $recentAverage > $previousAverage * 1.2 ? 'rising' : ($recentAverage < $previousAverage * .8 ? 'falling' : 'steady');
        }
        return [
            'stock' => $usable, 'blocked' => $blocked, 'physical' => $usable + $blocked,
            'sold_units' => $sold, 'observed_days' => $days, 'daily_demand' => round($demand, 3),
            'target' => $target, 'reorder_point' => $trigger, 'safety_stock' => $buffer,
            'effective_stock' => $effective, 'suggested' => $suggested, 'coverage' => $coverage,
            'expiring_units' => $expiring, 'expiry_risk' => $risk, 'horizon_risk' => $riskInHorizon,
            'next_expiry' => $nextExpiry, 'priority' => $priority, 'trend' => $trend,
            'no_movement' => $days >= 30 && $sold === 0 && $usable > 0,
            'lead_days' => $leadDays, 'review_days' => $reviewDays,
        ];
    }
}
