<?php

namespace App\Http\Controllers;

use App\Services\{BarchiFacilities,Catalog,PrintProfile,RxTemplates};
use Illuminate\Http\Request;
use Illuminate\Support\{MessageBag,ViewErrorBag};
use Illuminate\Support\Facades\{Crypt,DB};
use Illuminate\Validation\{Rule,ValidationException};

class PrescriptionController
{
    private const CLINICAL = ['patient_name','facility','age','sex','bp','pulse','respiration','temperature','weight','diagnosis','notes'];

    private function records()
    {
        $user=auth()->user();
        $user->requirePermission('prescriptions.manage');
        $query=DB::table('prescriptions as r')->join('sales as s','s.id','=','r.sale_id')->select('r.*','s.sold','s.print_profile');
        if(!$user->allows('prescriptions.all')) $query->where('s.user_id',$user->id);
        return $query;
    }
    public function index(?Request $request = null)
    {
        $request ??= request();
        $filters=$request->validate([
            'q'=>'nullable|string|max:80', 'status'=>'nullable|in:all,draft,verified',
            'page'=>'nullable|integer|min:1',
        ]);
        $query=$this->records();
        // Summaries use exactly the same access scope as the rows; never leak other staff's records.
        $summary=(clone $query)->select([])->selectRaw(
            'COUNT(*) as total, COALESCE(SUM(CASE WHEN r.verified_at IS NULL THEN 1 ELSE 0 END), 0) as draft'
        )->first();
        $counts=['total'=>(int)$summary->total,'draft'=>(int)$summary->draft,
            'verified'=>(int)$summary->total-(int)$summary->draft];
        $term=trim($filters['q']??'');
        if($term!=='') {
            // Treat wildcard characters literally, consistently in SQLite and MySQL.
            $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%';
            $query->where(function($search) use($term,$like) {
                $search->whereRaw("r.reference LIKE ? ESCAPE '!'",[$like]);
                if(preg_match('/^(?:RX-|BILL[- #]*|#)?([0-9]{1,18})$/i',$term,$match)) {
                    $number=(int)$match[1];
                    if(str_starts_with(strtoupper($term),'RX-')) $search->orWhere('r.id',$number);
                    elseif(str_starts_with(strtoupper($term),'BILL')) $search->orWhere('r.sale_id',$number);
                    else $search->orWhere('r.id',$number)->orWhere('r.sale_id',$number);
                }
            });
        }
        if(($filters['status']??'all')==='draft') $query->whereNull('r.verified_at');
        if(($filters['status']??'all')==='verified') $query->whereNotNull('r.verified_at');
        $records=$query->latest('r.id')->paginate(25)->appends(array_intersect_key($filters,array_flip(['q','status'])));
        return response()->view('prescriptions',compact('records','counts','filters'))
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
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
            abort_unless($rx->verified_at,409,'Save and verify the copy before printing.');
            if($rx->template_snapshot) {
                $snapshot=json_decode($rx->template_snapshot,true,512,JSON_THROW_ON_ERROR);
                return response()->view('rx-templates.print',compact('rx','items','clinical')+[
                    'design'=>$snapshot['design'],'mode'=>'verified','reference'=>'RX-'.str_pad($rx->id,6,'0',STR_PAD_LEFT),
                    'templateLabel'=>$snapshot['name'].' · v'.$snapshot['version'],'backUrl'=>'/prescriptions/'.$id,'fontStatus'=>RxTemplates::fonts(),
                ])->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
            }
            // Standard printing supports all optional fields too. No custom template is required.
            return response()->view('print.prescription',compact('rx','items','clinical')+[
                'profile'=>PrintProfile::resolve($rx->print_profile),'legacy'=>$rx->print_profile===null,'format'=>'a4',
            ])->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
        }
        if(!$rx->verified_at) return $this->form($rx,$items);
        return response()->view('prescription',compact('rx','items','clinical')+['templates'=>RxTemplates::available()])
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }

    /** Redisplay only this response; never flash patient/clinical input into the session. */
    private function form(object $rx,$items,?array $input=null,?MessageBag $messages=null)
    {
        $templates=RxTemplates::available();
        $suggestedCode='PAT-RX-'.str_pad($rx->id,6,'0',STR_PAD_LEFT);
        $formInput=$input ?? ['patient_code'=>$suggestedCode,'template_id'=>$templates->firstWhere('is_default',true)->id ?? ''];
        $rxErrors=$messages ?? new MessageBag();
        return response()->view('prescription',compact('rx','items','templates','suggestedCode','formInput','rxErrors')+[
            'clinical'=>[], 'errors'=>new ViewErrorBag(), 'facilities'=>BarchiFacilities::all(),
        ],$rxErrors->any()?422:200)->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }

    private function invalid(Request $request,object $rx,$items,MessageBag $messages)
    {
        if($request->expectsJson()) return response()->json([
            'message'=>'Review the highlighted fields. Your entries have not been cleared.', 'errors'=>$messages->messages(),
        ],422)->header('Cache-Control','private, no-store');
        $text=static fn($value)=>is_string($value)?mb_substr($value,0,10000):'';
        $input=[];
        foreach(['patient_code','prescriber','issued'] as $key) $input[$key]=$text($request->input($key));
        $template=$request->input('template_id');
        $input['template_id']=is_scalar($template)?substr((string)$template,0,30):'';
        foreach($items as $item) $input['directions'][$item->id]=$text($request->input('directions.'.$item->id));
        foreach(self::CLINICAL as $key) $input['clinical'][$key]=$text($request->input('clinical.'.$key));
        return $this->form($rx,$items,$input,$messages);
    }

    public function verify(Request $request,int $id)
    {
        $rx=$this->records()->where('r.id',$id)->first();
        abort_unless($rx,404);
        abort_if($rx->verified_at,409,'This copy is already saved and locked. Open the saved copy; do not submit it again.');
        $items=Catalog::dispensed($rx->sale_id);
        $validator=validator($request->all(),[
            'patient_code'=>'bail|required|string|max:60','prescriber'=>'bail|required|string|max:120',
            'issued'=>'bail|required|date_format:Y-m-d|before_or_equal:'.substr($rx->sold,0,10),
            'directions'=>'nullable|array|max:100','directions.*'=>'bail|nullable|string|max:1000','confirmed'=>'accepted',
            'next'=>'nullable|in:view,print',
            'template_id'=>['bail','nullable','integer',Rule::exists('prescription_templates','id')->where('is_active',true)],
            'clinical'=>'nullable|array:'.implode(',',self::CLINICAL),
            'clinical.patient_name'=>'nullable|string|max:100','clinical.facility'=>'nullable|string|max:200',
            'clinical.age'=>'nullable|string|max:20','clinical.sex'=>'nullable|in:Female,Male,Other,Not recorded',
            'clinical.bp'=>'nullable|string|max:30','clinical.pulse'=>'nullable|string|max:30',
            'clinical.respiration'=>'nullable|string|max:30','clinical.temperature'=>'nullable|string|max:30',
            'clinical.weight'=>'nullable|string|max:30','clinical.diagnosis'=>'nullable|string|max:500',
            'clinical.notes'=>'nullable|string|max:2000',
        ],[
            'patient_code.required'=>'Keep the suggested patient / visit code, or enter the existing code from your patient register.',
            'prescriber.required'=>'Copy the doctor / prescriber name from the original prescription.',
            'issued.required'=>'Choose the issue date written on the original prescription. Do not guess the date.',
            'issued.date_format'=>'Enter a valid original issue date using the date picker.',
            'issued.before_or_equal'=>'The original issue date cannot be later than the sale date ('.substr($rx->sold,0,10).').',
            'confirmed.accepted'=>'Check the confirmation box after comparing the details with the original.',
            'template_id.exists'=>'This print design is no longer available. Select an active design or the standard layout.',
            'directions.*.max'=>'Keep each medicine’s original directions within 1,000 characters. Do not shorten clinical instructions to bypass this limit.',
            'directions.*.string'=>'Enter the original directions as text, not a list or file.',
        ],[
            'patient_code'=>'patient / visit code','prescriber'=>'prescriber name','issued'=>'original issue date',
            'template_id'=>'print design','clinical.patient_name'=>'patient name','clinical.facility'=>'original clinic / hospital',
            'clinical.age'=>'age','clinical.sex'=>'sex','clinical.bp'=>'blood pressure','clinical.pulse'=>'pulse',
            'clinical.respiration'=>'respiration','clinical.temperature'=>'temperature','clinical.weight'=>'weight',
            'clinical.diagnosis'=>'diagnosis','clinical.notes'=>'original notes',
        ]);
        $validator->after(function($validator) use($request,$items) {
            $directions=$request->input('directions',[]);
            if($items->isEmpty()) $validator->errors()->add('directions','No dispensed medicines are linked to this sale. Check the sale before preparing a copy.');
            elseif(is_array($directions) || $directions===null) {
                $directions=$directions ?? [];
                $entered=array_filter($directions,fn($v)=>is_string($v) && trim($v)!=='');
                if(!$entered) $validator->errors()->add('directions','In step 2, copy the exact original directions for at least one medicine. Blank medicines are not included on the copy.');
                if(array_diff(array_keys($directions),$items->keys()->all())) $validator->errors()->add('directions','One medicine does not belong to this sale. Reopen the copy and use only the listed medicines.');
            }
        });
        if($validator->fails()) return $this->invalid($request,$rx,$items,$validator->errors());
        $data=$validator->validated();
        $print=($data['next']??'view')==='print';
        // Check BEFORE saving, not after an unauthorized print request has already locked a copy.
        if($print) $request->user()->requirePermission('documents.print');
        $directions=array_filter($data['directions'],fn($v)=>filled($v));
        $clinical=array_filter($data['clinical']??[],fn($v)=>filled($v));
        try {
            DB::transaction(function() use($data,$id,$directions,$clinical) {
                $snapshot=RxTemplates::snapshot(empty($data['template_id'])?null:(int)$data['template_id']);
                $saved=DB::table('prescriptions')->where('id',$id)->whereNull('verified_at')->update([
                    'patient_code'=>Crypt::encryptString($data['patient_code']), 'prescriber'=>Crypt::encryptString($data['prescriber']),
                    'issued'=>$data['issued'],'verified_by'=>auth()->id(),'verified_at'=>now(), 'template_snapshot'=>$snapshot,
                    'clinical_record'=>$clinical ? Crypt::encryptString(json_encode($clinical,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) : null,
                ]);
                abort_unless($saved,409,'This copy is already saved and locked. Open the saved copy; do not submit it again.');
                foreach($directions as $product=>$text) DB::table('prescription_items')->insert([
                    'prescription_id'=>$id,'product_id'=>$product,'directions'=>Crypt::encryptString($text),
                ]);
            });
        } catch(ValidationException $error) {
            return $this->invalid($request,$rx,$items,new MessageBag($error->errors()));
        }
        $destination='/prescriptions/'.$id.($print?'?print=1':'');
        if($request->expectsJson()) return response()->json(['redirect'=>$destination])->header('Cache-Control','private, no-store');
        return redirect($destination)->with('status','Prescription copy saved and locked. You can now print it.');
    }
}
