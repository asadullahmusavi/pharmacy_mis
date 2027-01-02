<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class InventoryPlanning
{
    /** Three grouped/bulk reads, never a query for each product or each day. */
    public static function forProducts(Collection $products): Collection
    {
        if ($products->isEmpty()) return collect();
        $ids = $products->pluck('id')->all();
        $zone = new DateTimeZone(config('app.timezone', 'Asia/Kabul'));
        $today = new DateTimeImmutable(today()->toDateString(), $zone);
        $start = $today->modify('-30 days');
        $usage = DB::table('lines as l')->join('sales as s', 's.id', '=', 'l.sale_id')
            ->join('batches as b', 'b.id', '=', 'l.batch_id')->whereIn('b.product_id', $ids)
            ->where('s.sold', '>=', $start)->where('s.sold', '<', $today)
            ->selectRaw('b.product_id, DATE(s.sold) as day, SUM(l.qty) as qty')
            ->groupBy('b.product_id')->groupByRaw('DATE(s.sold)')->get()->groupBy('product_id');
        $firstReceipts = DB::table('batches')->whereIn('product_id', $ids)
            ->selectRaw('product_id, MIN(arrived) as first_receipt')->groupBy('product_id')->pluck('first_receipt', 'product_id');
        $batches = DB::table('batches')->whereIn('product_id', $ids)->where('stock', '>', 0)
            // SQLite can retain a timestamp in a DATE column (legacy/demo receipts).
            ->selectRaw('product_id, stock, DATE(expiry) as expiry')->get()->groupBy('product_id');
        $lead = max(1, min(90, (int) config('inventory.lead_days', 7)));
        $review = max(1, min(90, (int) config('inventory.review_days', 7)));

        return $products->map(function ($product) use ($today, $start, $zone, $usage, $firstReceipts, $batches, $lead, $review) {
            $days = $usage->get($product->id, collect())->pluck('qty', 'day');
            $observedFrom = isset($firstReceipts[$product->id])
                ? (new DateTimeImmutable($firstReceipts[$product->id], $zone))->setTime(0, 0) : $start;
            // Historical imported sales may predate the earliest retained receipt.
            if ($days->isNotEmpty()) $observedFrom = min($observedFrom, new DateTimeImmutable($days->keys()->min(), $zone));
            $observedFrom = min(max($observedFrom, $start), $today);
            $daily = [];
            for ($day = $observedFrom; $day < $today; $day = $day->modify('+1 day')) $daily[] = (int) ($days[$day->format('Y-m-d')] ?? 0);
            $lots = $batches->get($product->id, collect())->map(fn($b) => ['stock' => (int) $b->stock, 'expiry' => $b->expiry])->all();
            $stats = StockForecast::calculate($daily, $lots, (int) $product->minimum, $today, $lead, $review);
            // Do not mutate Catalog objects shared by other dashboard components.
            return (object) array_merge((array) $product, $stats);
        })->sort(function ($a, $b) {
            $rank = ['out' => 0, 'urgent' => 1, 'reorder' => 2, 'expiry' => 3, 'ok' => 4];
            return [$rank[$a->priority], $a->coverage ?? PHP_INT_MAX, -$a->expiry_risk, $a->id]
                <=> [$rank[$b->priority], $b->coverage ?? PHP_INT_MAX, -$b->expiry_risk, $b->id];
        })->values();
    }
}
