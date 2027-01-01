<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Catalog
{
    public static function unitId(string $label): int
    {
        DB::table('units')->insertOrIgnore(['label' => $label]);

        return DB::table('units')->where('label', $label)->value('id');
    }

    public static function products()
    {
        $stock = DB::table('batches')->where('expiry', '>', today()->toDateString())
            ->selectRaw('product_id, sum(stock) as units')->groupBy('product_id');

        return DB::table('products')->join('units as u', 'u.id', '=', 'products.unit_id')
            ->leftJoinSub($stock, 'available', 'products.id', '=', 'available.product_id')
            ->selectRaw('products.*, u.label as unit, coalesce(available.units,0) as stock')->orderBy('name')->get();
    }

    // Use completed calendar days so the estimate doesn't vary by time of day.
    public static function replenishment($products)
    {
        $usage = DB::table('lines as l')->join('sales as s', 's.id', '=', 'l.sale_id')
            ->join('batches as b', 'b.id', '=', 'l.batch_id')
            ->where('s.sold', '>=', today()->subDays(30))->where('s.sold', '<', today())
            ->groupBy('b.product_id')->selectRaw('b.product_id, sum(l.qty) as sold_qty')
            ->pluck('sold_qty', 'product_id');

        return $products->map(function ($p) use ($usage) {
            $sold = (int) ($usage[$p->id] ?? 0);
            $target = max($p->minimum, (int) ceil($sold * 14 / 30));
            $p->suggested = max(0, $target - $p->stock);
            $p->coverage = $sold ? (int) floor($p->stock * 30 / $sold) : null;

            return $p;
        })->filter(fn ($p) => $p->suggested > 0)
            ->sortBy(fn ($p) => $p->stock ? ($p->coverage ?? PHP_INT_MAX) : -1);
    }

    public static function batches()
    {
        return DB::table('batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->join('units as u', 'u.id', '=', 'p.unit_id')
            ->join('suppliers as s', 's.id', '=', 'b.supplier_id')
            ->select('b.*', 'p.name', 'u.label as unit', 's.name as supplier')->orderBy('expiry');
    }

    public static function dispensed(int $sale)
    {
        return DB::table('lines as l')->join('batches as b', 'b.id', '=', 'l.batch_id')
            ->join('products as p', 'p.id', '=', 'b.product_id')->join('units as u', 'u.id', '=', 'p.unit_id')
            ->where('l.sale_id', $sale)->groupBy('p.id','p.name','u.label')
            ->selectRaw('p.id, p.name, u.label as unit, SUM(l.qty) as qty')->get()->keyBy('id');
    }
}
