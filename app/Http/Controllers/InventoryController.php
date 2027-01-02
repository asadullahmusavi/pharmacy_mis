<?php

namespace App\Http\Controllers;

use App\Services\{Catalog,Erp,InventoryPlanning};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class InventoryController
{
    public function index()
    {
        $user = auth()->user();
        $user->requirePermission('inventory.view');
        $products = Catalog::products();
        $planning = null; $planningTotals = null; $planStatus = 'reorder';
        // Demand history and batch quantities must not leak through inventory-only access.
        if ($user->allows('sales.all') && $user->allows('stock.view')) {
            $data = request()->validate(['plan_status' => 'nullable|in:reorder,expiry,inactive,all', 'plan_page' => 'nullable|integer|min:1|max:1000000']);
            $planStatus = $data['plan_status'] ?? 'reorder';
            $all = InventoryPlanning::forProducts($products);
            $planningTotals = [
                'reorder' => $all->where('suggested', '>', 0)->count(),
                'blocked' => $all->sum('blocked'),
                'risk' => $all->sum('expiry_risk'),
                'inactive' => $all->where('no_movement', true)->count(),
            ];
            $filtered = $all->filter(fn($p) => match ($planStatus) {
                'reorder' => $p->suggested > 0,
                'expiry' => $p->blocked > 0 || $p->expiring_units > 0,
                'inactive' => $p->no_movement,
                default => true,
            })->values();
            $page = (int) ($data['plan_page'] ?? 1);
            $planning = new LengthAwarePaginator($filtered->forPage($page, 20)->values(), $filtered->count(), 20, $page, [
                'path' => url('/inventory'), 'pageName' => 'plan_page',
            ]);
            $planning->withQueryString()->fragment('stock-planning');
        }
        return view('inventory', compact('products','planning','planningTotals','planStatus'));
    }
    private function prices(): array { return ['price'=>'required|integer|between:1,1000000','minimum'=>'required|integer|between:0,1000000','restricted'=>'required|boolean']; }
    public function create(Request $request)
    {
        $request->user()->requirePermission('inventory.manage');
        $data=$request->validate($this->prices()+['sku'=>'required|string|max:60|unique:products','name'=>'required|string|max:150','unit'=>'required|string|max:50']);
        \App\Services\ProductOperations::locked($request->user(),function() use($data,$request) {
            $request->user()->requirePermission('inventory.manage');
            if (DB::table('product_barcodes')->where('code',$data['sku'])->exists()) Erp::reject('This SKU is an existing registered barcode. Use a distinct SKU.');
            try { $key='G:'.\App\Services\Barcode::gtin($data['sku']); if (DB::table('product_barcodes')->where('lookup_key',$key)->exists()) Erp::reject('This SKU conflicts with a registered GTIN.'); } catch (\InvalidArgumentException) {}
            $data['unit_id']=Catalog::unitId($data['unit']); unset($data['unit']); $id=DB::table('products')->insertGetId($data);
            \App\Services\Access::audit($request->user(),null,'product.created',['product_id'=>$id,'sku'=>$data['sku']]);
        });
        return back()->with('status','Product added. Receive a batch to make it available.');
    }
    public function price(Request $request,int $id)
    {
        $request->user()->requirePermission('inventory.manage'); abort_unless(DB::table('products')->where('id',$id)->exists(),404);
        $data=$request->validate($this->prices());
        \App\Services\ProductOperations::locked($request->user(),function() use($request,$id,$data) {
            $request->user()->requirePermission('inventory.manage');
            $before=DB::table('products')->where('id',$id)->first(); abort_unless($before,404);
            DB::table('products')->where('id',$id)->update($data);
            \App\Services\Access::audit($request->user(),null,'product.price-policy',['product_id'=>$id,'before'=>['price'=>$before->price,'minimum'=>$before->minimum,'restricted'=>$before->restricted],'after'=>$data]);
        }); return back()->with('status','Product updated.');
    }
    public function suppliers() { auth()->user()->requirePermission('suppliers.view'); return view('suppliers',['suppliers'=>DB::table('suppliers')->orderBy('name')->get()]); }
    public function addSupplier(Request $request)
    {
        $request->user()->requirePermission('suppliers.manage');
        DB::table('suppliers')->insert($request->validate(['name'=>'required|string|max:100|unique:suppliers','city'=>'required|string|max:80','phone'=>['nullable','regex:/^(?:\\+93|0)[2-7][0-9]{8}$/']]));
        return back()->with('status','Supplier added.');
    }
    public function stock()
    {
        auth()->user()->requirePermission('stock.view');
        return view('stock',['products'=>Catalog::products(),'suppliers'=>DB::table('suppliers')->orderBy('name')->get(),
            'batches'=>Catalog::batches()->paginate(50), 'removed'=>DB::table('withdrawals as w')->join('batches as b','b.id','=','w.batch_id')
                ->join('products as p','p.id','=','b.product_id')->join('users as u','u.id','=','w.user_id')
                ->select('w.*','b.lot','p.name','u.name as staff')->latest('w.id')->limit(25)->get()]);
    }
    public function receive(Request $request)
    {
        $request->user()->requirePermission('purchases.create');
        $data=$request->validate(['token'=>'required|uuid','supplier_id'=>'required|integer|exists:suppliers,id','product_id'=>'required|integer|exists:products,id',
            'invoice'=>'required|string|max:60','lot'=>'required|string|max:60','expiry'=>'required|date_format:Y-m-d|after:today',
            'cost'=>'required|integer|between:0,1000000','received'=>'required|integer|between:1,1000000']);
        Erp::purchase($request->user(),['token'=>$data['token'],'supplier_id'=>$data['supplier_id'],'invoice'=>$data['invoice'],
            'due_date'=>today()->addDays(30)->toDateString(),'paid'=>0,'freight'=>0,'lines'=>[['product_id'=>$data['product_id'],
                'lot'=>$data['lot'],'expiry'=>$data['expiry'],'cost'=>$data['cost'],'qty'=>$data['received'],'discount'=>0]]]);
        return back()->with('status','Stock and supplier payable posted. Record payment in Purchases.');
    }
    public function withdraw(Request $request) { Erp::withdraw($request->user(),$request->all()); return back()->with('status','Withdrawal and inventory loss posted.'); }
}
