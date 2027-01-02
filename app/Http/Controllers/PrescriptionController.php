<?php

namespace App\Http\Controllers;

use App\Services\{Catalog,PrintProfile,RxTemplates};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Crypt,DB};

class PrescriptionController
{
    private function records()
    {
        auth()->user()->requirePermission('prescriptions.manage');
        return DB::table('prescriptions as r')->join('sales as s','s.id','=','r.sale_id')->select('r.*','s.sold','s.print_profile');
    }
    public function index()
    {
        $records=$this->records()->latest('r.id')->paginate(25);
        return response()->view('prescriptions',compact('records'))->header('Cache-Control','private, no-store');
    }
    public function show(Request $request,int $id)
    {
        $rx=$this->records()->where('r.id',$id)->first();
        abort_unless($rx,404);
        $items=Catalog::dispensed($rx->sale_id);
        $clinical=[];
        if($rx->verified_at) {
            $rx->patient_code=Crypt::decryptString($rx->patient_code);
            $rx->prescriber=Crypt::decryptString($rx->prescriber);
            $rx->staff=DB::table('users')->where('id',$rx->verified_by)->value('name');
            $clinical=$rx->clinical_record ? json_decode(Crypt::decryptString($rx->clinical_record),true,512,JSON_THROW_ON_ERROR) : [];
            $directions=DB::table('prescription_items')->where('prescription_id',$id)->pluck('directions','product_id');
            $items=$items->only($directions->keys()->all());
            foreach($items as $item) $item->directions=Crypt::decryptString($directions[$item->id]);
        }
        if($request->boolean('print')) {
            $request->user()->requirePermission('documents.print');
            abort_unless($rx->verified_at,409,'Verify the copy before printing.');
            if($rx->template_snapshot) {
                $snapshot=json_decode($rx->template_snapshot,true,512,JSON_THROW_ON_ERROR);
                return response()->view('rx-templates.print',compact('rx','items','clinical')+[
                    'design'=>$snapshot['design'],'mode'=>'verified','reference'=>'RX-'.str_pad($rx->id,6,'0',STR_PAD_LEFT),
                    'templateLabel'=>$snapshot['name'].' · v'.$snapshot['version'],'backUrl'=>'/prescriptions/'.$id,'fontStatus'=>RxTemplates::fonts(),
                ])->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
            }
            // Never silently restyle pre-existing verified copies with a new template.
            return response()->view('print.prescription',compact('rx','items')+[
                'profile'=>PrintProfile::resolve($rx->print_profile),'legacy'=>$rx->print_profile===null,'format'=>'a4',
            ])->header('Cache-Control','private, no-store');
        }
        return response()->view('prescription',compact('rx','items','clinical')+['templates'=>RxTemplates::available()])->header('Cache-Control','private, no-store');
    }
    public function verify(Request $request,int $id)
    {
        $rx=$this->records()->where('r.id',$id)->first();
        abort_unless($rx,404);
        abort_if($rx->verified_at,409,'This copy has already been verified.');
        $items=Catalog::dispensed($rx->sale_id);
        $validator=validator($request->all(),[
            'patient_code'=>'required|string|max:60','prescriber'=>'required|string|max:120',
            'issued'=>'required|date_format:Y-m-d|before_or_equal:'.substr($rx->sold,0,10),
            'directions'=>'required|array|max:100','directions.*'=>'nullable|string|max:1000','confirmed'=>'accepted',
            'template_id'=>'nullable|integer|exists:prescription_templates,id',
            'clinical'=>'nullable|array:patient_name,age,sex,bp,pulse,respiration,temperature,weight,diagnosis,notes',
            'clinical.patient_name'=>'nullable|string|max:100','clinical.age'=>'nullable|string|max:20',
            'clinical.sex'=>'nullable|in:Female,Male,Other,Not recorded',
            'clinical.bp'=>'nullable|string|max:30','clinical.pulse'=>'nullable|string|max:30',
            'clinical.respiration'=>'nullable|string|max:30','clinical.temperature'=>'nullable|string|max:30',
            'clinical.weight'=>'nullable|string|max:30','clinical.diagnosis'=>'nullable|string|max:500',
            'clinical.notes'=>'nullable|string|max:2000',
        ]);
        // No clinical fields are flashed back into the session on a failed verification.
        if($validator->fails()) return back()->withErrors($validator);
        $data=$validator->validated();
        $directions=array_filter($data['directions'],fn($v)=>filled($v));
        if(!$directions || array_diff(array_keys($directions),$items->keys()->all())) {
            return back()->withErrors(['directions'=>'Copy the original directions for at least one dispensed item.']);
        }
        $clinical=array_filter($data['clinical']??[],fn($v)=>filled($v));
        if($clinical && empty($data['template_id'])) {
            return back()->withErrors(['template_id'=>'Choose a designed template to include the optional clinical record on the printed copy.']);
        }
        DB::transaction(function() use($data,$id,$directions,$clinical) {
            $snapshot=RxTemplates::snapshot(empty($data['template_id'])?null:(int)$data['template_id']);
            $saved=DB::table('prescriptions')->where('id',$id)->whereNull('verified_at')->update([
                'patient_code'=>Crypt::encryptString($data['patient_code']), 'prescriber'=>Crypt::encryptString($data['prescriber']),
                'issued'=>$data['issued'],'verified_by'=>auth()->id(),'verified_at'=>now(), 'template_snapshot'=>$snapshot,
                'clinical_record'=>$clinical ? Crypt::encryptString(json_encode($clinical,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) : null,
            ]);
            abort_unless($saved,409,'This copy has already been verified.');
            foreach($directions as $product=>$text) {
                DB::table('prescription_items')->insert(['prescription_id'=>$id,'product_id'=>$product,'directions'=>Crypt::encryptString($text)]);
            }
        });
        return redirect('/prescriptions/'.$id);
    }
}
