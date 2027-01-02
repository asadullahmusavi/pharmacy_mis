<?php
namespace App\Http\Controllers;

use App\Models\{PermissionRole,User};
use App\Services\{Access,Catalog,DrugSearch,EmployeeOperations,ProductOperations};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController
{
    public function search(Request $request)
    {
        $data=$request->validate(['q'=>'required|string|max:255','mode'=>'nullable|in:search,scan']);
        if (($data['mode']??'search')==='scan') return response()->json(DrugSearch::resolve($request->user(),$data['q']));
        $request->validate(['q'=>'max:120']);
        return response()->json(['products'=>DrugSearch::find($request->user(),$data['q'])]);
    }
    public function product(Request $request,int $id)
    {
        $request->user()->requirePermission('inventory.manage');
        $product=DB::table('products as p')->join('units as u','u.id','=','p.unit_id')->where('p.id',$id)->select('p.*','u.label as unit')->first();
        abort_unless($product,404);
        return view('operations.product',['product'=>$product,'barcodes'=>DB::table('product_barcodes')->where('product_id',$id)->get(),'shelves'=>DB::table('shelves')->orderBy('code')->get(),
            'physical'=>$request->user()->allows('stock.view')?DB::table('batches')->where('product_id',$id)->sum('stock'):null]);
    }
    public function metadata(Request $r,int $id) { ProductOperations::metadata($r->user(),$id,$r->all()); return back()->with('status','Drug details and default shelf updated.'); }
    public function barcode(Request $r,int $id) { ProductOperations::barcode($r->user(),$id,$r->all()); return back()->with('status','Barcode registered for exactly one sale unit.'); }
    public function removeBarcode(Request $r,int $id) { ProductOperations::removeBarcode($r->user(),$id,$r->all()); return back()->with('status','Barcode mapping removed and audited.'); }
    public function lifecycle(Request $r,int $id) { ProductOperations::lifecycle($r->user(),$id,$r->all()); return redirect('/drug-recovery')->with('status','Drug lifecycle action completed. Transaction history was not deleted.'); }
    public function recovery(Request $r)
    {
        $r->user()->requirePermission('inventory.archive');
        $data=$r->validate(['q'=>'nullable|string|max:120','state'=>'nullable|in:archived,all,unused']);
        $state=$data['state']??'archived'; $q=DB::table('products as p');
        if ($state==='archived') $q->whereNotNull('archived_at');
        if ($state==='unused') {
            foreach (['batches','stock_balances','stock_movements','prescription_items'] as $table) $q->whereNotExists(fn($sub)=>$sub->selectRaw('1')->from($table)->whereColumn($table.'.product_id','p.id'));
        }
        if (!empty($data['q'])) {
            $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$data['q']).'%';
            $q->where(fn($s)=>$s->whereRaw("p.name LIKE ? ESCAPE '!'",[$term])->orWhereRaw("p.sku LIKE ? ESCAPE '!'",[$term]));
        }
        return view('operations.recovery',['products'=>$q->orderBy('p.name')->paginate(30)->withQueryString(),'state'=>$state]);
    }
    public function shelves(Request $r)
    {
        $r->user()->requirePermission('stock.view');
        $shelves=DB::table('shelves')->orderBy('code')->get();
        $stocks=DB::table('batches as b')->join('products as p','p.id','=','b.product_id')->where('b.stock','>',0)
            ->selectRaw('COALESCE(b.shelf_id,p.shelf_id) AS location,SUM(b.stock) AS physical,COUNT(*) AS lots')->groupByRaw('COALESCE(b.shelf_id,p.shelf_id)')->get()->keyBy('location');
        $data=$r->validate(['location'=>'nullable|integer|min:0']);
        $batches=Catalog::batches()->where('b.stock','>',0);
        if (isset($data['location'])) $batches->whereRaw('COALESCE(b.shelf_id,p.shelf_id,0) = ?',[(int)$data['location']]);
        return view('operations.shelves', ['shelves'=>$shelves,'stocks'=>$stocks,'batches'=>$batches->paginate(30)->withQueryString()]);
    }
    public function shelf(Request $r,?int $id=null) { ProductOperations::shelf($r->user(),$r->all(),$id); return back()->with('status','Shelf saved. Existing location history is retained.'); }
    public function locate(Request $r) { ProductOperations::locate($r->user(),$r->all()); return back()->with('status','Batch location updated and audited; quantities are unchanged.'); }
    public function losses(Request $r)
    {
        $r->user()->requirePermission('stock.view');
        $r->validate(['kind'=>'nullable|in:damaged,expired,recalled,other','q'=>'nullable|string|max:120']);
        $q=DB::table('withdrawals as w')->join('batches as b','b.id','=','w.batch_id')->join('products as p','p.id','=','b.product_id')->join('users as u','u.id','=','w.user_id')->select('w.*','p.name','b.lot','u.name as staff');
        if ($r->filled('kind')) $q->where('w.kind',$r->input('kind'));
        if ($r->filled('q')) { $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$r->input('q')).'%'; $q->where(fn($s)=>$s->whereRaw("p.name LIKE ? ESCAPE '!'",[$term])->orWhereRaw("b.lot LIKE ? ESCAPE '!'",[$term])); }
        return view('operations.losses',['losses'=>$q->latest('w.id')->paginate(30)->withQueryString(),
            'batches'=>$r->user()->allows('stock.withdraw')?Catalog::batches()->where('b.stock','>',0)->get():collect()]);
    }
    public function roles(Request $r)
    {
        $r->user()->requirePermission('roles.manage');
        $r->validate(['edit'=>'nullable|integer|min:1']);
        return view('operations.roles',['templates'=>PermissionRole::orderBy('name')->get(),'editing'=>$r->filled('edit')?PermissionRole::findOrFail($r->edit):null,'permissions'=>Access::LABELS]);
    }
    public function role(Request $r,?int $id=null) { EmployeeOperations::role($r->user(),$r->all(),$id); return redirect('/roles')->with('status','Permission role saved. Assigned employees must sign in again.'); }
    public function attendance(Request $r)
    {
        $r->user()->requirePermission('attendance.self');
        $data=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $from=$data['from']??today()->startOfMonth()->toDateString(); $to=$data['to']??today()->toDateString();
        if ($from>$to) \App\Services\Erp::reject('The start date must not follow the end date.');
        $q=DB::table('employee_attendance as a')->join('users as u','u.id','=','a.user_id')->select('a.*','u.name','u.employee_code','u.department')->whereBetween('work_date',[$from,$to]);
        if (!$r->user()->allows('attendance.all')) $q->where('a.user_id',$r->user()->id);
        return view('operations.attendance',['entries'=>$q->latest('a.id')->paginate(30)->withQueryString(),'from'=>$from,'to'=>$to,
            'open'=>DB::table('employee_attendance')->where('user_id',$r->user()->id)->whereNull('clocked_out_at')->first(),
            'todayRecord'=>DB::table('employee_attendance')->where('user_id',$r->user()->id)->where('work_date',today()->toDateString())->first()]);
    }
    public function clock(Request $r) { $data=$r->validate(['action'=>'required|in:in,out']); EmployeeOperations::attendance($r->user(),$data['action']); return back()->with('status','Attendance recorded using Kabul server time.'); }
}
