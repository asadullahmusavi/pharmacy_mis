<?php

require __DIR__.'/rx-templates.php';

use App\Http\Controllers\PrescriptionController;
use App\Services\Checkout;
use Illuminate\Support\Facades\{Crypt,DB};
use Illuminate\Support\Str;

auth()->setUser($manager);
$controller=app(PrescriptionController::class);
$sale=app(Checkout::class)->sell($manager,['token'=>(string)Str::uuid(),'items'=>[['id'=>1,'qty'=>1]],'expected'=>25,'paid'=>25]);
$copy=DB::table('prescriptions')->insertGetId(['sale_id'=>$sale,'reference'=>'FORM-REGRESSION']);
$url='/prescriptions/'.$copy;
$valid=['patient_code'=>'PT-REGRESSION','prescriber'=>'Synthetic prescriber <not markup>','issued'=>substr(DB::table('sales')->where('id',$sale)->value('sold'),0,10),
    'directions'=>[1=>"Copied text for testing only.\nمتن آزمایشی"],'confirmed'=>1,'template_id'=>''];
$requestFor=function(array $data,bool $json=true) use($manager,$url) {
    $request=asRequest($manager,$url,$data,'POST');if($json)$request->headers->set('Accept','application/json');return $request;
};
$html=$controller->show(asRequest($manager,$url),$copy)->getContent();
verify(str_contains($html,'PAT-RX-'.str_pad($copy,6,'0',STR_PAD_LEFT)),'new copy suggests a visit code');
verify(str_contains($html,'Which code or ID should I use?')&&str_contains($html,'at least one medicine'),'code guidance and required directions visible');
verify(strpos($html,'id="rx-step-2"')<strpos($html,'id="rx-optional"'),'medicine directions precede optional clinical details');
$response=$controller->verify($requestFor([]),$copy);$errors=$response->getData(true)['errors'];
verify($response->getStatusCode()===422&&isset($errors['patient_code'],$errors['prescriber'],$errors['issued'],$errors['directions'],$errors['confirmed']),'all required errors returned together');
verify(str_contains($response->headers->get('Cache-Control'),'no-store'),'validation JSON is not cacheable');
verify(DB::table('prescriptions')->where('id',$copy)->value('verified_at')===null,'failed verification makes no database write');
foreach([null,[],[1=>'   '],[1=>['nested']],[999999=>'Forged medicine']] as $badDirections){
    $response=$controller->verify($requestFor(array_replace($valid,['directions'=>$badDirections])),$copy);
    verify($response->getStatusCode()===422,'empty, malformed or unrelated medicine directions rejected');
}
$response=$controller->verify($requestFor(array_replace($valid,['issued'=>today()->addYear()->toDateString()])),$copy);
verify(isset($response->getData(true)['errors']['issued']),'date after sale rejected with field-specific error');
// Standard layout now supports clinical details. A genuinely missing required field still fails.
$response=$controller->verify($requestFor(array_replace($valid,['prescriber'=>'','clinical'=>['notes'=>'Synthetic private note']])),$copy);
verify(isset($response->getData(true)['errors']['prescriber'])&&!isset($response->getData(true)['errors']['template_id']),'standard layout does not demand a custom design for optional details');
verify(!str_contains($response->getContent(),'Synthetic private note'),'JSON errors do not echo clinical values');
session()->forget('_old_input');
$response=$controller->verify($requestFor(array_replace($valid,['directions'=>[1=>''],'clinical'=>['notes'=>'Synthetic private note']]),false),$copy);
$html=$response->getContent();
verify($response->getStatusCode()===422,'no-JavaScript invalid POST redisplays the form');
verify(str_contains($html,'value="PT-REGRESSION"')&&str_contains($html,'Synthetic prescriber &lt;not markup&gt;')&&str_contains($html,'Synthetic private note'),'valid text retained and HTML escaped in the same response');
verify(!session()->has('_old_input'),'clinical values never flashed into session old input');
verify(str_contains($response->headers->get('Cache-Control'),'no-store')&&$response->headers->get('Referrer-Policy')==='no-referrer','redisplayed clinical form has privacy headers');
verify(!preg_match('/name="confirmed"[^>]*checked/',$html),'confirmation is reset after invalid POST');
$malformed=array_replace($valid,['patient_code'=>['bad'],'prescriber'=>['bad'],'issued'=>['bad'],'template_id'=>['bad'],'directions'=>[1=>['bad']],'clinical'=>['notes'=>['bad']]]);
$response=$controller->verify($requestFor($malformed,false),$copy);
verify($response->getStatusCode()===422&&str_contains($response->getContent(),'rx-copy-form'),'malformed arrays redisplay without PHP or Blade type errors');
$active=DB::table('prescription_templates')->where('is_active',true)->value('id');
DB::table('prescription_templates')->where('id',$active)->update(['is_active'=>false]);
$response=$controller->verify($requestFor(array_replace($valid,['template_id'=>$active,'clinical'=>['notes'=>'Private archived-template regression']]),false),$copy);
verify($response->getStatusCode()===422&&str_contains($response->getContent(),'Unavailable print design'),'archived design gets actionable error and retains selection');
verify(!session()->has('_old_input'),'archived template errors do not flash clinical input');
DB::table('prescription_templates')->where('id',$active)->update(['is_active'=>true]);
auth()->setUser($cashier);
verify($cashier->allows('prescriptions.manage')&&!$cashier->allows('prescriptions.all')&&!$cashier->allows('settings.manage'),'cashier can enter own copies without admin rights');
verify(!$cashier->allows('prescriptions.dispense'),'copy access does not authorize restricted-medicine sales');
refuses(fn()=>$controller->show(asRequest($cashier,$url),$copy),404,'cashier cannot view another staff prescription');
refuses(fn()=>$controller->show(asRequest($cashier,$url,['print'=>1]),$copy),404,'cashier cannot print another staff prescription');
refuses(fn()=>$controller->verify($requestFor($valid),$copy),404,'cashier cannot verify another staff prescription');
verify(!str_contains($controller->index()->getContent(),'FORM-REGRESSION'),'cashier register excludes another staff prescription');
$ownSale=app(Checkout::class)->sell($cashier,['token'=>(string)Str::uuid(),'items'=>[['id'=>1,'qty'=>1]],'expected'=>25,'paid'=>25,'rx'=>'CASHIER-OWN-COPY']);
$ownCopy=(int)DB::table('prescriptions')->where('sale_id',$ownSale)->value('id');$ownUrl='/prescriptions/'.$ownCopy;
verify($ownCopy>0&&$controller->show(asRequest($cashier,$ownUrl),$ownCopy)->getStatusCode()===200,'cashier can attach a reference and open own prescription');
$ownRequest=asRequest($cashier,$ownUrl,$valid,'POST');$ownRequest->headers->set('Accept','application/json');
verify($controller->verify($ownRequest,$ownCopy)->getStatusCode()===200,'cashier saves own copy without manager approval or password');
verify($controller->show(asRequest($cashier,$ownUrl,['print'=>1]),$ownCopy)->getStatusCode()===200,'cashier prints own verified copy');
$cashier->denied_permissions=['documents.print'];$cashier->save();
refuses(fn()=>$controller->show(asRequest($cashier,$ownUrl,['print'=>1]),$ownCopy),403,'explicit print restriction enforced');
$cashier->denied_permissions=['prescriptions.manage'];$cashier->save();
refuses(fn()=>$controller->show(asRequest($cashier,$ownUrl),$ownCopy),403,'explicit prescription restriction enforced');
$cashier->denied_permissions=[];$cashier->is_active=false;$cashier->save();
refuses(fn()=>$controller->show(asRequest($cashier,$ownUrl),$ownCopy),403,'inactive staff cannot access prescriptions');
$cashier->is_active=true;$cashier->save();
auth()->setUser($accountant);refuses(fn()=>$controller->show(asRequest($accountant,$url),$copy),403,'accountant does not gain clinical record access');
auth()->setUser($pharmacist);
verify($pharmacist->allows('prescriptions.all')&&$pharmacist->allows('prescriptions.dispense'),'pharmacist retains clinical access without admin rights');
verify($controller->show(asRequest($pharmacist,$url),$copy)->getStatusCode()===200,'pharmacist opens another staff copy without admin approval');
$pharmacist->denied_permissions=['prescriptions.manage'];$pharmacist->save();
verify(!$pharmacist->allows('prescriptions.all')&&!$pharmacist->allows('prescriptions.dispense'),'prescription restrictions propagate');
$pharmacist->denied_permissions=[];$pharmacist->save();
auth()->setUser($manager);
$optional=['patient_name'=>'Synthetic test patient','facility'=>'Kateb Curative Hospital','notes'=>'Synthetic note retained in standard print'];
$response=$controller->verify($requestFor(array_replace($valid,['clinical'=>$optional])),$copy);
verify($response->getStatusCode()===200&&$response->getData(true)['redirect']===$url,'AJAX save returns saved copy URL');
$record=DB::table('prescriptions')->find($copy);
verify($record->verified_at!==null&&Crypt::decryptString($record->patient_code)===$valid['patient_code'],'patient code encrypted and copy verified');
$stored=DB::table('prescription_items')->where('prescription_id',$copy)->first();
verify(Crypt::decryptString($stored->directions)===$valid['directions'][1],'original multiline and Dari directions retained exactly');
verify(!str_contains($record->prescriber,'Synthetic')&&!str_contains($stored->directions,'Copied text'),'stored prescriber and directions encrypted');
verify(json_decode(Crypt::decryptString($record->clinical_record),true)===$optional,'patient and facility details encrypted without a custom template');
$print=$controller->show(asRequest($manager,$url,['print'=>1]),$copy)->getContent();
foreach($optional as $value)verify(str_contains($print,$value),'standard print includes optional value: '.$value);
refuses(fn()=>$controller->verify($requestFor($valid),$copy),409,'duplicate submission cannot overwrite verified copy');
verify(DB::table('prescription_items')->where('prescription_id',$copy)->count()===1,'duplicate creates no extra item');
verify(str_contains($controller->show(asRequest($manager,$url),$copy)->getContent(),'Saved and locked'),'clear completion feedback');
echo "PASS prescription form integration suite complete\n";
