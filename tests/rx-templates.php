<?php

// Existing tests initialize only an isolated in-memory/explicit test database.
require __DIR__.'/access.php';

use App\Services\RxTemplates;
use App\Http\Controllers\{RxTemplateController,PrescriptionController};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Crypt};

auth()->setUser($manager);
$input=RxTemplates::preset('classic')+['name'=>'Test bilingual pad','version'=>0,'is_active'=>1,'is_default'=>1,
    'actor_password'=>'Controls-manager-test-2027!','identity_confirmed'=>1];
$input['name_en']='Fictional Test Clinic';$input['name_fa']='کلینیک نمونه';
$input['subtitle_fa']='مشخصات نمونه برای آزمایش';
refuses(fn()=>RxTemplates::save($cashier,$input),403,'cashier cannot design stationery');
rejects(fn()=>RxTemplates::save($manager,array_replace($input,['actor_password'=>'incorrect'])),'template changes require manager password');
rejects(fn()=>RxTemplates::save($manager,array_replace($input,['accent'=>'not-a-colour'])),'invalid CSS colour rejected');
rejects(fn()=>RxTemplates::save($manager,array_replace($input,['custom_font'=>'Font;Name','title_font'=>'custom'])),'unsupported font-name characters rejected');
rejects(fn()=>RxTemplates::save($manager,array_replace($input,['paper'=>'a0'])),'unsupported paper size rejected');

// Regression: a browser-autofilled email in an unused font field blocked preview AND save.
$namedFonts=array_replace($input,['title_font'=>'titr','body_font'=>'titr','custom_font'=>'autofill@example.test','is_default'=>0]);
$clean=RxTemplates::validateDesign($namedFonts);
verify($clean['custom_font']==='' && $clean['title_font']==='titr' && $clean['body_font']==='titr','unused custom font ignored without changing selected fonts');
$preview=app(RxTemplateController::class)->preview(asRequest($manager,'/prescription-templates/preview',$namedFonts,'POST'));
verify($preview->getStatusCode()===200 && str_contains($preview->getContent(),'data-title-font="titr"') && !str_contains($preview->getContent(),'autofill@example.test'),'preview accepts named fonts with an autofilled email');
$fontId=RxTemplates::save($manager,$namedFonts);
verify(RxTemplates::design(RxTemplates::find($fontId))['custom_font']==='','saving named fonts discards unused autofill');
foreach(['title_font','body_font'] as $slot) {
    $custom=array_replace($input,[$slot=>'custom','custom_font'=>'  B Titr  ']);
    verify(RxTemplates::validateDesign($custom)['custom_font']==='B Titr','valid custom font trimmed for '.$slot);
    verify(RxTemplates::validateDesign(array_replace($custom,['custom_font'=>'فونت نمونه']))['custom_font']==='فونت نمونه','Unicode font name accepted for '.$slot);
    foreach(['',null,'   ','autofill@example.test','Font;Name',str_repeat('A',61),['B Titr']] as $badFont) {
        rejects(fn()=>RxTemplates::validateDesign(array_replace($custom,['custom_font'=>$badFont])),'invalid active custom font rejected for '.$slot);
    }
}
$customBase=RxTemplates::validateDesign(array_replace($input,['title_font'=>'custom','custom_font'=>'B Titr']));
verify(RxTemplates::validateDesign(['title_font'=>'titr','body_font'=>'titr'],$customBase)['custom_font']==='','switching saved custom design to named fonts clears unused family');
verify(RxTemplates::validateDesign(['body_font'=>'custom'],$customBase)['custom_font']==='B Titr','saved custom family retained while it is still selected');
rejects(fn()=>RxTemplates::validateDesign(array_replace($namedFonts,['title_font'=>'unknown'])),'unknown font selection remains invalid');
$customId=RxTemplates::save($manager,array_replace($namedFonts,['title_font'=>'custom','custom_font'=>'B Titr']));
RxTemplates::save($manager,array_replace($namedFonts,['version'=>1]),$customId);
verify(RxTemplates::design(RxTemplates::find($customId))['custom_font']==='','editing a saved custom template to Titr ignores stale autofill');

$id=RxTemplates::save($manager,$input);
verify((bool)RxTemplates::find($id)->is_default,'template default saved');
$other=RxTemplates::save($manager,array_replace($input,['name'=>'Second pad']));
verify(DB::table('prescription_templates')->where('is_default',true)->count()===1 && !RxTemplates::find($id)->is_default,'only one default template');
$snapshot=DB::transaction(fn()=>RxTemplates::snapshot($id));
$updated=array_replace($input,['version'=>1,'name_en'=>'Changed heading','is_default'=>0]);
RxTemplates::save($manager,$updated,$id);
verify(json_decode($snapshot,true)['design']['name_en']==='Fictional Test Clinic','snapshot survives design changes');
rejects(fn()=>RxTemplates::save($manager,$updated,$id),'stale editor cannot overwrite changes');
$raw=RxTemplates::validateDesign(array_replace($input,['logo_data'=>'untrusted content']));
verify($raw['logo_data']===null,'raw logo request data ignored');
$logo=UploadedFile::fake()->image('logo.png',100,80);
$design=RxTemplates::validateDesign($input,[],$logo);
verify(str_starts_with($design['logo_data'],'data:image/png;base64,'),'raster logo sanitized');
rejects(fn()=>RxTemplates::validateDesign($input,[],UploadedFile::fake()->createWithContent('not-an-image.txt','This is not an image.')),'non-image logo rejected');
$rxId=DB::table('prescriptions')->insertGetId(['sale_id'=>$printSale,'reference'=>'RX-TEMPLATE-TEST']);
$verify=asRequest($manager,'/prescriptions/'.$rxId,[
    'patient_code'=>'PT-TEST-001','prescriber'=>'Test prescriber','issued'=>today()->toDateString(),
    'template_id'=>$id,'directions'=>[1=>"Original text only.\nمتن آزمایشی"],
    'clinical'=>['patient_name'=>'Synthetic patient','age'=>'30 years','notes'=>'Test note — no medical advice'],'confirmed'=>1,
],'POST');
app(PrescriptionController::class)->verify($verify,$rxId);
$record=DB::table('prescriptions')->find($rxId);
verify($record->template_snapshot!==null && !str_contains($record->clinical_record,'Synthetic patient'),'clinical data encrypted and design saved');
verify(json_decode(Crypt::decryptString($record->clinical_record),true)['age']==='30 years','clinical data decrypts correctly');
$html=app(PrescriptionController::class)->show(asRequest($manager,'/prescriptions/'.$rxId,['print'=>1]),$rxId)->getContent();
verify(str_contains($html,'Changed heading') && str_contains($html,'Synthetic patient') && str_contains($html,'rx-page-template'),'verified copy uses designed print view');
refuses(fn()=>app(PrescriptionController::class)->verify($verify,$rxId),409,'verified record remains immutable');
RxTemplates::save($manager,array_replace($updated,['version'=>2,'is_active'=>0]),$id);
rejects(fn()=>DB::transaction(fn()=>RxTemplates::snapshot($id)),'archived design cannot be attached to new copy');
$html=app(PrescriptionController::class)->show(asRequest($manager,'/prescriptions/'.$rxId,['print'=>1]),$rxId)->getContent();
verify(str_contains($html,'Changed heading'),'archived design still prints from saved snapshot');
foreach(RxTemplates::PRESETS as $key=>$preset) {
    $response=app(RxTemplateController::class)->preview(asRequest($manager,'/prescription-templates/preview',array_replace($input,['preset'=>$key]),'POST'));
    verify(str_contains($response->getContent(),'rx-preset-'.$key),'render preset '.$key);
}
$escaped=app(RxTemplateController::class)->preview(asRequest($manager,'/prescription-templates/preview',array_replace($input,['name_en'=>'<b>Literal heading</b>']),'POST'))->getContent();
verify(str_contains($escaped,'&lt;b&gt;Literal heading&lt;/b&gt;'),'template markup rendered as plain text');
verify(!str_contains($html,'fonts.googleapis.com') && !str_contains($html,'cdn.jsdelivr.net'),'no third-party font requests from clinical print page');
verify(DB::table('access_audits')->where('action','rx-template.updated')->exists(),'template changes audited');
echo "PASS prescription template integration suite complete\n";
