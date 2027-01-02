<?php

require __DIR__.'/prescriptions.php';

use App\Http\Controllers\{PrescriptionController,PrescriptionWorkspaceController};
use App\Services\{BarchiFacilities,Checkout};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$workspace=app(PrescriptionWorkspaceController::class);
auth()->setUser($cashier);
$counts=fn()=>[DB::table('sales')->count(),DB::table('prescriptions')->count(),DB::table('journals')->count(),DB::table('batches')->sum('stock')];
$before=$counts();
verify($workspace->examples()->getStatusCode()===200,'cashier opens Barchi examples without administrator access');
foreach(BarchiFacilities::all() as $key=>$facility){
    $response=$workspace->examplePrint($key);$html=$response->getContent();
    verify($response->getStatusCode()===200&&str_contains($html,'NOT A PRESCRIPTION')&&str_contains($html,$facility['name']),'labelled printable sample: '.$key);
    verify(str_contains($response->headers->get('Cache-Control'),'no-store'),'sample response not cached');
}
verify($before===$counts(),'examples insert no sales, prescriptions, journal entries or stock changes');
refuses(fn()=>$workspace->examplePrint('missing-facility'),404,'unknown sample key rejected');
$cashier->denied_permissions=['documents.print'];$cashier->save();
refuses(fn()=>$workspace->examplePrint('barchi-opd'),403,'sample print respects print denial');
$cashier->denied_permissions=[];$cashier->save();
$sale=app(Checkout::class)->sell($cashier,['token'=>(string)Str::uuid(),'items'=>[['id'=>1,'qty'=>1]],'expected'=>25,'paid'=>25]);
$before=$counts();
$request=asRequest($cashier,'/prescriptions/start',['sale_id'=>$sale],'POST');
$response=$workspace->attach($request);
$copy=(int)DB::table('prescriptions')->where('sale_id',$sale)->value('id');
verify($copy>0&&str_ends_with($response->getTargetUrl(),'/prescriptions/'.$copy),'attach copy after completed sale without a reference');
verify(DB::table('prescriptions')->where('id',$copy)->value('reference')==='LOCAL-SALE-'.str_pad($sale,6,'0',STR_PAD_LEFT),'generated reference clearly local, not a hospital document number');
$after=$counts();verify($after[0]===$before[0]&&$after[2]===$before[2]&&$after[3]===$before[3],'attaching copy does not resell medicines or change accounts');
$workspace->attach($request);
verify(DB::table('prescriptions')->where('sale_id',$sale)->count()===1,'repeated attach reopens existing copy');
$foreign=(int)DB::table('sales')->where('user_id',$manager->id)->value('id');
refuses(fn()=>$workspace->attach(asRequest($cashier,'/prescriptions/start',['sale_id'=>$foreign],'POST')),404,'cashier cannot attach other staff sale');
$start=$workspace->start(asRequest($cashier,'/prescriptions/start'))->getContent();
verify(!str_contains($start,'value="'.$foreign.'"'),'cashier sale selector excludes another staff sale');
$data=['patient_code'=>'DEMO-SAVE-PRINT','prescriber'=>'Synthetic test prescriber','issued'=>substr(DB::table('sales')->where('id',$sale)->value('sold'),0,10),
    'directions'=>[1=>'Synthetic test text only'],'confirmed'=>1,'template_id'=>'','next'=>'print','clinical'=>['facility'=>'Barchi National 100-Bed Hospital']];
$verify=asRequest($cashier,'/prescriptions/'.$copy,$data,'POST');$verify->headers->set('Accept','application/json');
$cashier->denied_permissions=['documents.print'];$cashier->save();
refuses(fn()=>app(PrescriptionController::class)->verify($verify,$copy),403,'save-and-print checks print rights before saving');
verify(DB::table('prescriptions')->where('id',$copy)->value('verified_at')===null,'denied print action leaves copy unsaved');
$cashier->denied_permissions=[];$cashier->save();
$response=app(PrescriptionController::class)->verify($verify,$copy);
verify($response->getData(true)['redirect']==='/prescriptions/'.$copy.'?print=1','save-and-print returns exact print destination');
auth()->setUser($accountant);refuses(fn()=>$workspace->examples(),403,'accountant has no prescription examples access');
auth()->setUser($manager);
echo "PASS prescription workspace integration suite complete\n";
