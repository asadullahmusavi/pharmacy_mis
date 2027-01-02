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

    public static function products(bool $includeArchived = false)
    {
        $stock = DB::table('batches')->where('expiry', '>=', today()->addDay()->toDateString())
            ->selectRaw('product_id, sum(stock) as units')->groupBy('product_id');
        $codes=DB::table('product_barcodes')->select('product_id','code')->get()->groupBy('product_id');
        return DB::table('products')->join('units as u', 'u.id', '=', 'products.unit_id')
            ->leftJoin('shelves as shelf','shelf.id','=','products.shelf_id')
            ->when(!$includeArchived,fn($q)=>$q->whereNull('products.archived_at'))
            ->leftJoinSub($stock, 'available', 'products.id', '=', 'available.product_id')
            ->selectRaw('products.*, u.label as unit, shelf.code as shelf, coalesce(available.units,0) as stock')->orderBy('name')->orderBy('products.id')->get()->map(function($p) use($codes) { $p->barcodes=($codes[$p->id]??collect())->pluck('code')->all(); return $p; });
    }

    // Shared, expiry-aware planning. Call only where all-stock/all-sales reads are allowed.
    public static function replenishment($products)
    {
        return InventoryPlanning::forProducts($products)->filter(fn($p) => $p->suggested > 0)->values();
    }

    public static function batches()
    {
        return DB::table('batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->join('units as u', 'u.id', '=', 'p.unit_id')
            ->join('suppliers as s', 's.id', '=', 'b.supplier_id')
            ->leftJoin('shelves as bs','bs.id','=','b.shelf_id')->leftJoin('shelves as ps','ps.id','=','p.shelf_id')
            ->select('b.*', 'p.name', 'u.label as unit', 's.name as supplier')->selectRaw('COALESCE(bs.code,ps.code) as shelf')->orderBy('expiry')->orderBy('b.id');
    }

    public static function dispensed(int $sale)
    {
        return DB::table('lines as l')->join('batches as b', 'b.id', '=', 'l.batch_id')
            ->join('products as p', 'p.id', '=', 'b.product_id')->join('units as u', 'u.id', '=', 'p.unit_id')
            ->where('l.sale_id', $sale)->groupBy('p.id','p.name','u.label')
            ->selectRaw('p.id, p.name, u.label as unit, SUM(l.qty) as qty')->get()->keyBy('id');
    }
}
