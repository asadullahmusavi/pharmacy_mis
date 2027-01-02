<?php

namespace App\Http\Controllers;

use App\Services\Access;
use App\Services\PrintProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DocumentController
{
    public function settings(Request $request)
    {
        $request->user()->requirePermission('settings.manage');
        return view('print.settings',['profile'=>PrintProfile::current()]);
    }
    public function saveSettings(Request $request)
    {
        $request->user()->requirePermission('settings.manage');
        $data=$request->validate(['pharmacy_name'=>'required|string|max:150','address'=>'required|string|max:500',
            'phone'=>'nullable|string|max:50','email'=>'nullable|email|max:150','license'=>'nullable|string|max:100',
            'signatory'=>'nullable|string|max:100','footer'=>'nullable|string|max:300','confirmed'=>'accepted','actor_password'=>'required|string']);
        if (! Hash::check($data['actor_password'],$request->user()->password)) throw ValidationException::withMessages(['actor_password'=>'Your current password is incorrect.']);
        unset($data['actor_password']);
        DB::transaction(function() use($request,$data) {
            DB::table('document_settings')->where('id',1)->lockForUpdate()->first();
            $request->user()->refresh()->requirePermission('settings.manage');
            DB::table('document_settings')->where('id',1)->update(['profile'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_by'=>$request->user()->id,'updated_at'=>now()]);
            Access::audit($request->user(),null,'print.settings.updated',['fields'=>array_keys($data)]);
        });
        return back()->with('status','Print identity saved. New sales and purchases snapshot these details; older snapshots do not change.');
    }
    public function sale(Request $request,int $id)
    {
        $request->user()->requirePermission('documents.print'); $request->user()->requirePermission('sales.view');
        $sale=DB::table('sales as s')->join('users as u','u.id','=','s.user_id')->select('s.*','u.name as staff')->where('s.id',$id)->first();
        abort_unless($sale && ($request->user()->allows('sales.all') || (int)$sale->user_id===(int)$request->user()->id),404);
        $lines=DB::table('lines as l')->join('batches as b','b.id','=','l.batch_id')->join('products as p','p.id','=','b.product_id')
            ->join('units as u','u.id','=','p.unit_id')->where('l.sale_id',$id)->select('l.*','b.lot','b.expiry','p.name','u.label as unit')->get();
        $request->validate(['format'=>'nullable|in:a4,thermal']);
        return response()->view('print.sale',['sale'=>$sale,'lines'=>$lines,'profile'=>PrintProfile::resolve($sale->print_profile),
            'legacy'=>$sale->print_profile===null,'format'=>$request->input('format','a4')])->header('Cache-Control','private, no-store');
    }
    public function purchase(Request $request,int $id)
    {
        $request->user()->requirePermission('documents.print'); $request->user()->requirePermission('purchases.view');
        $purchase=DB::table('purchases as p')->join('suppliers as s','s.id','=','p.supplier_id')->join('users as u','u.id','=','p.user_id')
            ->select('p.*','s.name as supplier','s.city','s.phone','u.name as staff')->where('p.id',$id)->first();
        abort_unless($purchase,404);
        $lines=DB::table('batches as b')->join('products as p','p.id','=','b.product_id')->join('units as u','u.id','=','p.unit_id')
            ->where('purchase_id',$id)->select('b.*','p.name','u.label as unit')->get();
        return response()->view('print.purchase',['purchase'=>$purchase,'lines'=>$lines,'profile'=>PrintProfile::resolve($purchase->print_profile),
            'legacy'=>$purchase->print_profile===null,'format'=>'a4'])->header('Cache-Control','private, no-store');
    }
}
