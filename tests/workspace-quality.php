<?php

// The imported suite refuses non-isolated databases before creating any fixtures.
require __DIR__.'/prescription-workspace.php';

use App\Http\Controllers\{PrescriptionController,PrescriptionWorkspaceController,RxTemplateController};
use App\Services\{Checkout,RxTemplates};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$rxController=app(PrescriptionController::class);
$templateController=app(RxTemplateController::class);
$viewData=fn($response)=>$response->getOriginalContent()->getData();
$reference='UX-LITERAL_%!';
auth()->setUser($cashier);
$sale=app(Checkout::class)->sell($cashier,['token'=>(string)Str::uuid(),'items'=>[['id'=>1,'qty'=>1]],'expected'=>25,'paid'=>25]);
app(PrescriptionWorkspaceController::class)->attach(asRequest($cashier,'/prescriptions/start',['sale_id'=>$sale,'reference'=>$reference],'POST'));
$copy=(int)DB::table('prescriptions')->where('sale_id',$sale)->value('id');
$response=$rxController->index(asRequest($cashier,'/prescriptions'));
$data=$viewData($response);
$expected=DB::table('prescriptions as r')->join('sales as s','s.id','=','r.sale_id')->where('s.user_id',$cashier->id)->count();
verify($data['counts']['total']===$expected,'register count scoped to the current cashier');
verify($data['counts']['total']===$data['counts']['draft']+$data['counts']['verified'],'register status totals reconcile');
verify(str_contains($response->headers->get('Cache-Control'),'no-store'),'register is not cached');
verify($response->headers->get('Referrer-Policy')==='no-referrer','register query not disclosed in outbound referrers');
foreach(['%', '_%', '%!', 'UX-LITERAL_%!','RX-'.str_pad($copy,6,'0',STR_PAD_LEFT),'Bill '.$sale] as $term) {
    $data=$viewData($rxController->index(asRequest($cashier,'/prescriptions',['q'=>$term])));
    verify($data['records']->total()===1 && (int)$data['records']->first()->id===$copy,'literal/reference/ID search: '.$term);
}
foreach(['draft','verified'] as $status) {
    $data=$viewData($rxController->index(asRequest($cashier,'/prescriptions',['status'=>$status])));
    verify($data['records']->every(fn($row)=>($row->verified_at===null)===($status==='draft')),'status filter: '.$status);
}
$foreign=DB::table('prescriptions as r')->join('sales as s','s.id','=','r.sale_id')->where('s.user_id',$manager->id)->value('r.id');
verify($foreign!==null,'other-staff fixture exists');
$data=$viewData($rxController->index(asRequest($cashier,'/prescriptions',['q'=>'RX-'.str_pad($foreign,6,'0',STR_PAD_LEFT)])));
verify($data['records']->total()===0,'ID search cannot reveal another staff member record');
foreach([['q'=>['bad']],['q'=>str_repeat('X',81)],['status'=>'unknown'],['page'=>0]] as $bad) {
    rejects(fn()=>$rxController->index(asRequest($cashier,'/prescriptions',$bad)),'invalid register filter rejected');
}
auth()->setUser($accountant);
refuses(fn()=>$rxController->index(asRequest($accountant,'/prescriptions')),403,'register summary requires prescription access');
refuses(fn()=>$templateController->index(asRequest($cashier,'/prescription-templates')),403,'template summary requires manager access');
auth()->setUser($manager);
$data=$viewData($rxController->index(asRequest($manager,'/prescriptions')));
verify($data['counts']['total']===DB::table('prescriptions')->count(),'authorized manager sees complete record count');
// Override the blank preset identity; a template name is not a clinic identity.
$template=array_replace(RxTemplates::preset('classic'),[
    'name'=>'UX-PAD_%!', 'name_en'=>'Synthetic clinic fixture - not a provider',
    'version'=>0,'is_active'=>1,'is_default'=>0,
    'actor_password'=>'Controls-manager-test-2027!','identity_confirmed'=>1,
]);
$designId=RxTemplates::save($manager,$template);
foreach(['%', '_%', '%!', 'UX-PAD_%!'] as $term) {
    $data=$viewData($templateController->index(asRequest($manager,'/prescription-templates',['q'=>$term])));
    verify($data['templates']->total()===1 && (int)$data['templates']->first()->id===$designId,'template search treats wildcard literally: '.$term);
}
foreach(['active','archived'] as $status) {
    $data=$viewData($templateController->index(asRequest($manager,'/prescription-templates',['status'=>$status])));
    verify($data['templates']->every(fn($row)=>(bool)$row->is_active===($status==='active')),'template status filter: '.$status);
    verify($data['counts']['total']===$data['counts']['active']+$data['counts']['archived'],'template status totals reconcile');
}
foreach([['q'=>['bad']],['q'=>str_repeat('X',101)],['status'=>'unknown'],['page'=>0]] as $bad) {
    rejects(fn()=>$templateController->index(asRequest($manager,'/prescription-templates',$bad)),'invalid template filter rejected');
}
// Disposable test-only rows exercise pagination without repeated password hashing.
$fixture=(array)DB::table('prescription_templates')->find($designId);
unset($fixture['id']);
for($i=0;$i<26;$i++) DB::table('prescription_templates')->insert(array_replace($fixture,['name'=>'UX-PAGE-'.str_pad($i,2,'0',STR_PAD_LEFT)]));
$data=$viewData($templateController->index(asRequest($manager,'/prescription-templates',['q'=>'UX-PAGE-','status'=>'active'])));
verify($data['templates']->total()===26 && $data['templates']->count()===24,'template library paginates large collections');
verify(str_contains($data['templates']->nextPageUrl(),'q=UX-PAGE-') && str_contains($data['templates']->nextPageUrl(),'status=active'),'pagination preserves search and status');
foreach([$templateController->index(asRequest($manager,'/prescription-templates')),$templateController->edit(asRequest($manager,'/prescription-templates/'.$designId.'/edit'),$designId)] as $response) {
    verify(str_contains($response->headers->get('Cache-Control'),'no-store'),'template workspace excludes browser caching');
}
echo "PASS workspace quality integration suite complete\n";
