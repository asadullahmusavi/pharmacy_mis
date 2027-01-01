<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Catalog
{
    public static function products()
    {
        $stock = DB::table('batches')->where('expiry', '>', today()->toDateString())
            ->selectRaw('product_id, sum(stock) as units')->groupBy('product_id');

        return DB::table('products')->leftJoinSub($stock, 'available', 'products.id', '=', 'available.product_id')
            ->selectRaw('products.*, coalesce(units,0) as stock')->orderBy('name')->get();
    }

    public static function batches()
    {
        return DB::table('batches as b')->join('products as p', 'p.id', '=', 'b.product_id')
            ->join('suppliers as s', 's.id', '=', 'b.supplier_id')
            ->select('b.*', 'p.name', 'p.unit', 's.name as supplier')->orderBy('expiry');
    }
}
