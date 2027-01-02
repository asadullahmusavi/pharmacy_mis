<?php

namespace App\Http\Controllers;

use App\Services\{PrintProfile,RxTemplates};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RxTemplateController
{
    public function index(Request $request)
    {
        $request->user()->requirePermission('settings.manage');
        $filters=$request->validate(['q'=>'nullable|string|max:100','status'=>'nullable|in:all,active,archived','page'=>'nullable|integer|min:1']);
        $query=DB::table('prescription_templates');
        $counts=['total'=>(clone $query)->count(),'active'=>(clone $query)->where('is_active',true)->count()];
        $counts['archived']=$counts['total']-$counts['active'];
        $term=trim($filters['q']??'');
        if($term!=='') $query->whereRaw("name LIKE ? ESCAPE '!'",['%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%']);
        if(($filters['status']??'all')==='active') $query->where('is_active',true);
        if(($filters['status']??'all')==='archived') $query->where('is_active',false);
        $templates=$query->orderByDesc('is_default')->orderBy('name')->orderBy('id')->paginate(24)
            ->appends(array_intersect_key($filters,array_flip(['q','status'])));
        return response()->view('rx-templates.index',compact('templates','counts','filters')+['presets'=>RxTemplates::PRESETS])
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }
    public function edit(Request $request, ?int $id = null)
    {
        $request->user()->requirePermission('settings.manage');
        $request->validate(['preset'=>'nullable|in:classic,dental,clinical,clinic,amber','copy'=>'nullable|boolean']);
        $template=$id ? RxTemplates::find($id) : null;
        $design=$template ? RxTemplates::design($template) : RxTemplates::preset($request->input('preset','classic'));
        if(!$template) {
            $profile=PrintProfile::current();
            $design=array_replace($design,['name_en'=>$profile['pharmacy_name']??'','address_en'=>$profile['address']??'',
                'phone'=>$profile['phone']??'','email'=>$profile['email']??'','registration'=>$profile['license']??'']);
        }
        $copy=$template && $request->boolean('copy');
        return response()->view('rx-templates.editor',['template'=>$copy?null:$template,'sourceId'=>$copy?$template->id:null,
            'initialName'=>$copy?$template->name.' (copy)':($template->name??''),'design'=>$design,'fonts'=>RxTemplates::FONTS,'fontStatus'=>RxTemplates::fonts(),'presets'=>RxTemplates::PRESETS])
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }
    public function save(Request $request, ?int $id = null)
    {
        $request->user()->requirePermission('settings.manage');
        $id=RxTemplates::save($request->user(),$request->all(),$id,$request->file('logo'));
        return redirect('/prescription-templates/'.$id.'/edit')->with('status','Template saved. Existing verified copies keep their original design snapshot.');
    }
    public function preview(Request $request)
    {
        $request->user()->requirePermission('settings.manage');
        $request->validate(['template_id'=>'nullable|integer|exists:prescription_templates,id','source_id'=>'nullable|integer|exists:prescription_templates,id','remove_logo'=>'nullable|boolean']);
        $baseId=$request->input('template_id') ?: $request->input('source_id');
        $base=$baseId ? RxTemplates::design(RxTemplates::find((int)$baseId)) : [];
        $design=RxTemplates::validateDesign($request->all(),$base,$request->file('logo'),$request->boolean('remove_logo'));
        return $this->document($design,'preview');
    }
    public function blank(Request $request,int $id)
    {
        $request->user()->requirePermission('settings.manage');
        $request->user()->requirePermission('documents.print');
        $template=RxTemplates::find($id);
        abort_unless($template->is_active,409,'Archived templates cannot be used for new stationery.');
        return $this->document(RxTemplates::design($template),'blank',$template->name.' · v'.$template->version);
    }
    private function document(array $design,string $mode,string $reference='Template preview')
    {
        return response()->view('rx-templates.print',['design'=>$design,'mode'=>$mode,'reference'=>$reference,
            'rx'=>null,'items'=>collect(),'clinical'=>[],'backUrl'=>'/prescription-templates','fontStatus'=>RxTemplates::fonts()])
            ->header('Cache-Control','private, no-store')->header('Referrer-Policy','no-referrer');
    }
}
