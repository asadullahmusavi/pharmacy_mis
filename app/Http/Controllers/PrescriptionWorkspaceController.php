<?php

namespace App\Http\Controllers;

use App\Services\BarchiFacilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrescriptionWorkspaceController
{
    private function actor()
    {
        $user=auth()->user();
        $user->requirePermission('prescriptions.manage');
        return $user;
    }

    public function start(Request $request)
    {
        $user=$this->actor();
        $data=$request->validate(['bill'=>'nullable|integer|min:1']);
        $sales=DB::table('sales as s')->whereExists(function($query) {
            $query->selectRaw('1')->from('lines')->whereColumn('lines.sale_id','s.id');
        });
        if(!$user->allows('prescriptions.all')) $sales->where('s.user_id',$user->id);
        if(!empty($data['bill'])) $sales->where('s.id',$data['bill']);
        $sales=$sales->select('s.id','s.sold')->latest('s.id')->limit(100)->get();
        $existing=DB::table('prescriptions')->whereIn('sale_id',$sales->pluck('id'))->pluck('id','sale_id');
        return response()->view('prescription-start',compact('sales','existing'))
            ->header('Cache-Control','private, no-store');
    }

    public function attach(Request $request)
    {
        $user=$this->actor();
        $data=$request->validate(['sale_id'=>'required|integer|min:1','reference'=>'nullable|string|max:80']);
        $id=DB::transaction(function() use($user,$data) {
            $user->refresh()->requirePermission('prescriptions.manage');
            // Serialize repeated submissions on the sale, including callers with different references.
            $sale=DB::table('sales')->where('id',$data['sale_id'])->lockForUpdate()->first();
            abort_unless($sale && ($user->allows('prescriptions.all') || (int)$sale->user_id===(int)$user->id),404);
            $existing=DB::table('prescriptions')->where('sale_id',$sale->id)->value('id');
            if($existing) return (int)$existing;
            abort_unless(DB::table('lines')->where('sale_id',$sale->id)->exists(),422,'This sale has no dispensed medicines.');
            $reference=trim($data['reference']??'');
            // An explicitly LOCAL reference never pretends to be a hospital's prescription number.
            return DB::table('prescriptions')->insertGetId(['sale_id'=>$sale->id,
                'reference'=>$reference!==''?$reference:'LOCAL-SALE-'.str_pad($sale->id,6,'0',STR_PAD_LEFT)]);
        },3);
        return redirect('/prescriptions/'.$id);
    }

    public function examples()
    {
        $this->actor();
        return response()->view('prescription-examples',['facilities'=>BarchiFacilities::all()])
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }

    public function examplePrint(string $key)
    {
        $user=$this->actor();
        $user->requirePermission('documents.print');
        $facility=BarchiFacilities::find($key);
        $number=array_search($key,array_keys(BarchiFacilities::all()),true)+1;
        // Read-only examples. Never create sales, prescriptions, inventory movements or patient records.
        return response()->view('print.prescription-example',compact('facility','number','key'))
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }
}
