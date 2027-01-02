<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Checkout;
use App\Services\SalesChart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController
{
    public function dashboard(Request $request)
    {
        $products = Catalog::products();
        $period = (int) $request->query('period', 7);
        if (! in_array($period, [7, 14, 30])) {
            $period = 7;
        }
        $plan = Catalog::replenishment($products);
        $low = $products->filter(fn ($p) => $p->stock <= $p->minimum);
        $alerts = Catalog::batches()->where('stock', '>', 0)->where('expiry', '<=', today()->addDays(60)->toDateString())->get();
        $daily = DB::table('sales')->where('sold', '>=', today()->subDays(2 * $period - 1))->where('sold', '<', today()->addDay())
            ->selectRaw('date(sold) as day, sum(total) as revenue, count(*) as orders')
            ->groupByRaw('date(sold)')->get()->keyBy('day');
        $days = collect(range($period - 1, 0))->map(fn ($n) => today()->subDays($n));
        $chart = SalesChart::series($days, $daily);
        $sales = $this->sales()->limit(6)->get();
        return view('dashboard', compact('chart', 'plan', 'period', 'products', 'low', 'alerts', 'daily', 'days', 'sales'));
    }

    public function pos()
    {
        return view('pos', ['products' => Catalog::products()]);
    }

    public function sell(Request $request, Checkout $checkout)
    {
        $data = $request->validate([
            'token' => 'required|uuid', 'expected' => 'required|integer|min:1',
            'paid' => 'required|integer|between:1,1000000000000', 'rx' => 'nullable|string|max:80',
            'items' => 'required|array|min:1|max:100', 'items.*.id' => 'required|integer|distinct|min:1',
            'items.*.qty' => 'required|integer|between:1,10000',
        ]);
        return redirect('/sales/'.$checkout->sell($request->user(), $data));
    }

    private function sales()
    {
        return DB::table('sales')->join('users', 'users.id', '=', 'sales.user_id')
            ->select('sales.id', 'sold', 'total', 'paid', 'users.name')->latest('sales.id');
    }

    public function history(Request $request)
    {
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $from = $request->from ?: today()->startOfMonth()->toDateString();
        $to = $request->to ?: today()->toDateString();
        if ($from > $to) {
            \App\Services\Erp::reject('The start date must not follow the end date.');
        }
        $query = $this->sales()->whereBetween('sold', [$from, $to.' 23:59:59']);
        $total = $query->sum('total');
        $sales = $query->paginate(30)->withQueryString();
        $cost = DB::table('lines as l')->join('batches as b', 'b.id', '=', 'l.batch_id')
            ->join('sales as s', 's.id', '=', 'l.sale_id')->whereBetween('sold', [$from, $to.' 23:59:59'])
            ->sum(DB::raw('COALESCE(l.cogs, b.cost * l.qty)'));
        return view('history', compact('sales', 'from', 'to', 'cost', 'total'));
    }

    public function receipt(int $id)
    {
        $sale = $this->sales()->where('sales.id', $id)->first();
        abort_unless($sale, 404);
        $lines = DB::table('lines as l')->join('batches as b', 'b.id', '=', 'l.batch_id')
            ->join('products as p', 'p.id', '=', 'b.product_id')->join('units as u', 'u.id', '=', 'p.unit_id')->where('sale_id', $id)
            ->select('p.name', 'u.label as unit', 'l.price', 'l.qty', 'b.lot', 'b.expiry')->get();
        $rx = auth()->user()->manager() ? DB::table('prescriptions')->where('sale_id', $id)->first() : null;
        return view('receipt', compact('sale', 'lines', 'rx'));
    }
}
