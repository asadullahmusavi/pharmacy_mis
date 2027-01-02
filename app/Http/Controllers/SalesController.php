<?php

namespace App\Http\Controllers;

use App\Services\{Catalog,Checkout,SalesChart};
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController
{
    public function dashboard(Request $request)
    {
        // The combined dashboard includes sales, finance and batch data. Every
        // constituent read permission is required, including per-user restrictions.
        foreach (['sales.all','finance.view','inventory.view','stock.view'] as $permission) {
            if (! $request->user()->allows($permission)) return view('workspace-home');
        }
        $products=Catalog::products(); $period=(int)$request->query('period',7);
        if(!in_array($period,[7,14,30])) $period=7;
        $plan=Catalog::replenishment($products); $low=$products->filter(fn($p)=>$p->stock<=$p->minimum);
        $alerts=Catalog::batches()->where('stock','>',0)->where('expiry','<=',today()->addDays(60)->toDateString())->get();
        $daily=DB::table('sales')->where('sold','>=',today()->subDays(2*$period-1))->where('sold','<',today()->addDay())
            ->selectRaw('date(sold) as day,sum(total) as revenue,count(*) as orders')->groupByRaw('date(sold)')->get()->keyBy('day');
        $days=collect(range($period-1,0))->map(fn($n)=>today()->subDays($n)); $chart=SalesChart::series($days,$daily); $sales=$this->sales()->limit(6)->get();
        return view('dashboard',compact('chart','plan','period','products','low','alerts','daily','days','sales'));
    }
    public function pos() { auth()->user()->requirePermission('sales.create'); return view('pos',['products'=>Catalog::products()]); }
    public function sell(Request $request,Checkout $checkout) { return redirect('/sales/'.$checkout->sell($request->user(),$request->all())); }
    private function sales()
    {
        $query=DB::table('sales')->join('users','users.id','=','sales.user_id')->select('sales.id','sales.user_id','sold','total','paid','users.name')->latest('sales.id');
        if(!auth()->user()->allows('sales.all')) $query->where('sales.user_id',auth()->id());
        return $query;
    }
    public function history(Request $request)
    {
        $request->user()->requirePermission('sales.view');
        $data = $request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','q'=>'nullable|string|max:120']);
        $from = $data['from'] ?? today()->startOfMonth()->toDateString();
        $to = $data['to'] ?? today()->toDateString();
        $term = trim($data['q'] ?? '');
        if ($from > $to) \App\Services\Erp::reject('The start date must not follow the end date.');
        $until = (new DateTimeImmutable($to, new DateTimeZone(config('app.timezone'))))->modify('+1 day')->format('Y-m-d H:i:s');
        $query = $this->sales()->where('sold', '>=', $from.' 00:00:00')->where('sold', '<', $until);
        if ($term !== '') {
            // Literal wildcard escaping; values remain bound, not interpolated into SQL.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(function ($match) use ($pattern, $term) {
                $match->whereExists(function ($lines) use ($pattern) {
                    $lines->selectRaw('1')->from('lines as sl')->join('batches as sb', 'sb.id', '=', 'sl.batch_id')
                        ->join('products as sp', 'sp.id', '=', 'sb.product_id')->whereColumn('sl.sale_id', 'sales.id')
                        ->where(fn($p) => $p->whereRaw("sp.name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("sp.sku LIKE ? ESCAPE '!'", [$pattern]));
                });
                if (preg_match('/^(?:SAL-)?0*([1-9][0-9]{0,14})$/i', $term, $receipt)) $match->orWhere('sales.id', (int) $receipt[1]);
            });
        }
        $total = (int) (clone $query)->sum('total');
        $sales = (clone $query)->paginate(30)->withQueryString();
        // One scoped receipt set drives every aggregate; split batches cannot multiply totals.
        $visibleIds = (clone $query)->reorder()->select('sales.id');
        $lines = DB::table('lines as l')->joinSub($visibleIds, 'visible_sales', 'visible_sales.id', '=', 'l.sale_id')
            ->join('batches as b', 'b.id', '=', 'l.batch_id');
        $units = (int) (clone $lines)->sum('l.qty');
        $average = $sales->total() ? (int) round($total / $sales->total()) : 0;
        $cost = $request->user()->allows('sales.profit') ? (int) (clone $lines)->sum(DB::raw('COALESCE(l.cogs,b.cost*l.qty)')) : null;
        $topProducts = (clone $lines)->join('products as p', 'p.id', '=', 'b.product_id')->join('units as u', 'u.id', '=', 'p.unit_id')
            ->groupBy('p.id','p.name','p.sku','u.label')->selectRaw('p.id, p.name, p.sku, u.label as unit, SUM(l.qty) as qty, SUM(l.qty*l.price) as revenue')
            ->orderByDesc('qty')->orderByDesc('revenue')->orderBy('p.id')->limit(10)->get();
        return view('history', compact('sales','from','to','cost','total','units','average','term','topProducts'));
    }
    public function receipt(int $id)
    {
        auth()->user()->requirePermission('sales.view');
        $sale=$this->sales()->where('sales.id',$id)->first(); abort_unless($sale,404);
        $lines=DB::table('lines as l')->join('batches as b','b.id','=','l.batch_id')->join('products as p','p.id','=','b.product_id')
            ->join('units as u','u.id','=','p.unit_id')->where('sale_id',$id)->select('p.name','u.label as unit','l.price','l.qty','b.lot','b.expiry')->get();
        $rx=auth()->user()->allows('prescriptions.manage') ? DB::table('prescriptions')->where('sale_id',$id)->first() : null;
        return view('receipt',compact('sale','lines','rx'));
    }
}
