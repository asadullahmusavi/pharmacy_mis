<?php

namespace App\Services;

use Illuminate\Support\Collection;

class SalesChart
{
    public static function series(Collection $days, Collection $daily): array
    {
        $length = $days->count();
        $read = fn ($offset, $column) => $days->map(function ($day) use ($daily, $offset, $column) {
            $key = $day->copy()->subDays($offset)->toDateString();

            return (int) ($daily->get($key)->$column ?? 0);
        });
        $current = $read(0, 'revenue');
        $previous = $read($length, 'revenue');
        $max = max($current->max(), $previous->max(), 4);
        $magnitude = 10 ** floor(log10($max / 4));
        $step = ceil($max / (4 * $magnitude)) * $magnitude;
        $top = 4 * $step;
        $orders = $read(0, 'orders')->take(-7)->values();
        $recent = $current->take(-7)->values();

        return [
            'now' => $current, 'before' => $previous, 'top' => $top,
            'currentPath' => self::path($current, $top),
            'previousPath' => self::path($previous, $top),
            'volume' => self::path($orders, max(1, $orders->max())),
            'revenue' => self::path($recent, max(1, $recent->max())),
        ];
    }

    // Horizontal tangents at the samples keep the curve within each day's endpoints.
    private static function path(Collection $values, int $top): string
    {
        $step = 600 / ($values->count() - 1);
        $path = '';
        $last = 0;
        foreach ($values as $index => $value) {
            $x = round($index * $step, 2);
            $y = round(158 - 148 * $value / $top, 2);
            $middle = round(($index - 0.5) * $step, 2);
            $path .= $index ? " C$middle $last $middle $y $x $y" : "M0 $y";
            $last = $y;
        }

        return $path;
    }
}
