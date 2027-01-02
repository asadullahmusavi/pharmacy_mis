<?php

namespace App\Http\Controllers;

use App\Services\{Catalog,Checkout,SalesChart};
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
        $request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $from=$request->from ?: today()->startOfMonth()->toDateString(); $to=$request->to ?: today()->toDateString();
        if($from>$to) \App\Services\Erp::reject('The start date must not follow the end date.');
        $query=$this->sales()->whereBetween('sold',[$from,$to.' 23:59:59']); $total=$query->sum('total'); $sales=$query->paginate(30)->withQueryString();
        $cost=null;
        if($request->user()->allows('sales.profit')) $cost=DB::table('lines as l')->join('batches as b','b.id','=','l.batch_id')
            ->join('sales as s','s.id','=','l.sale_id')->whereBetween('sold',[$from,$to.' 23:59:59'])->sum(DB::raw('COALESCE(l.cogs,b.cost*l.qty)'));
        return view('history',compact('sales','from','to','cost','total'));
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
