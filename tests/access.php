<?php

// checkout.php (loaded by erp.php) refuses non-isolated databases before migration.
require __DIR__.'/erp.php';

use App\Models\User;
use App\Services\{Access,Checkout,Erp,Notices,PrintProfile,Staff};
use App\Http\Controllers\{DocumentController,NotificationController,SalesController,StaffController};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function asRequest(User $user,string $url,array $data=[],string $method='GET'): Request {
    $r=Request::create($url,$method,$data); $r->setUserResolver(fn()=>$user); return $r;
}
function refuses(Closure $action,int $status,string $label): void {
    try {$action();} catch(\Symfony\Component\HttpKernel\Exception\HttpException $e) {verify($e->getStatusCode()===$status,$label);return;}
    throw new RuntimeException($label);
}
$manager->password='Controls-manager-test-2027!'; $manager->save(); $manager->refresh();
auth()->setUser($manager);
$profiles=[];
foreach(['pharmacist','accountant'] as $role) {
    $u=User::create(['name'=>'Test '.$role,'email'=>$role.'@controls.test','role'=>'cashier','password'=>'Controls-staff-test-2027!']);
    $u->access_profile=$role; $u->save(); $profiles[$role]=$u;
}
$pharmacist=$profiles['pharmacist']; $accountant=$profiles['accountant'];
verify($pharmacist->allows('prescriptions.manage') && !$pharmacist->allows('finance.view'),'pharmacist clinical/stock rights exclude finance');
verify($accountant->allows('finance.view') && !$accountant->allows('sales.create') && !$accountant->allows('prescriptions.manage'),'accountant is not a dispenser');
verify(!$cashier->allows('users.manage') && !$cashier->allows('sales.all'),'cashier least privilege');
$pharmacist->denied_permissions=['inventory.view']; $pharmacist->save();
verify(!$pharmacist->allows('purchases.create') && !$pharmacist->allows('stock.withdraw'),'dependent rights are denied');
$pharmacist->denied_permissions=[]; $pharmacist->save();
refuses(fn()=>Erp::cash($pharmacist,[]),403,'service denies unauthorized finance even without HTTP');
refuses(fn()=>app(Checkout::class)->sell($accountant,[]),403,'service denies accountant checkout');
$staffInput=['name'=>'Managed cashier','email'=>'managed@controls.test','profile'=>'cashier','is_active'=>1,
    'password'=>'Strong-staff-password-2027!','password_confirmation'=>'Strong-staff-password-2027!',
    'actor_password'=>'Controls-manager-test-2027!','denied_permissions'=>['documents.print']];
refuses(fn()=>Staff::save($cashier,$staffInput),403,'cashier cannot administer staff');
rejects(fn()=>Staff::save($manager,array_replace($staffInput,['actor_password'=>'incorrect'])),'admin password reconfirmation');
$managed=Staff::save($manager,$staffInput);
verify(!$managed->allows('documents.print') && $managed->allows('sales.create'),'per-user restrictions remove rights');
$oldVersion=$managed->access_version;
Staff::save($manager,array_replace($staffInput,['is_active'=>0,'password'=>null,'password_confirmation'=>null]),$managed->id);
$managed->refresh();verify(!$managed->is_active && $managed->access_version>$oldVersion && !$managed->allows('sales.view'),'deactivation and session version revocation');
rejects(fn()=>Staff::save($manager,$staffInput,$manager->id),'self-lockout blocked');
verify(DB::table('access_audits')->where('subject_id',$managed->id)->count()===2,'administrative changes audited');
verify(!str_contains((string)DB::table('access_audits')->where('subject_id',$managed->id)->value('details'),'Strong-staff-password'),'passwords absent from audit');
Notices::sync($manager,true);$count=Notices::visible($manager)->count();
Notices::sync($manager,true);verify(Notices::visible($manager)->count()===$count,'notification refresh is duplicate-safe');
$notice=Notices::visible($manager)->first();verify((bool)$notice,'inbox populated from real records');
$notifications=app(NotificationController::class);
refuses(fn()=>$notifications->read(asRequest($cashier,'/notifications/'.$notice->id.'/read',['read'=>1],'POST'),$notice->id),404,'notification ownership prevents IDOR');
$r=asRequest($manager,'/notifications/'.$notice->id.'/read',['read'=>1],'POST');$r->headers->set('Accept','application/json');
$notifications->read($r,$notice->id);verify(DB::table('workspace_notices')->where('id',$notice->id)->value('read_at')!==null,'mark read persists');
$r=asRequest($manager,'/notifications/'.$notice->id.'/read',['read'=>0],'POST');$r->headers->set('Accept','application/json');
$notifications->read($r,$notice->id);verify(DB::table('workspace_notices')->where('id',$notice->id)->value('read_at')===null,'mark unread persists');
$financeId=DB::table('workspace_notices')->insertGetId(['id'=>(string)Str::uuid(),'user_id'=>$cashier->id,'event_key'=>'test-hidden','permission'=>'finance.view',
    'category'=>'finance','title'=>'Hidden finance','body'=>'Never expose this','url'=>'/finance','created_at'=>now(),'updated_at'=>now()]);
verify(!Notices::visible($cashier)->where('event_key','test-hidden')->exists(),'current permissions filter stored notifications');
$settings=['pharmacy_name'=>'Fictional Test Pharmacy','address'=>'Test address only','phone'=>'Test phone','confirmed'=>'1','actor_password'=>'Controls-manager-test-2027!'];
app(DocumentController::class)->saveSettings(asRequest($manager,'/print-settings',$settings,'POST'));
verify(PrintProfile::current()['pharmacy_name']==='Fictional Test Pharmacy','configurable print identity saved');
$printSale=app(Checkout::class)->sell($cashier,['token'=>(string)Str::uuid(),'items'=>[['id'=>1,'qty'=>1]],'expected'=>25,'paid'=>100]);
$snapshot=DB::table('sales')->where('id',$printSale)->value('print_profile');
DB::table('document_settings')->where('id',1)->update(['profile'=>json_encode(['pharmacy_name'=>'Changed Test Pharmacy','address'=>'Another test address'])]);
verify(PrintProfile::resolve($snapshot)['pharmacy_name']==='Fictional Test Pharmacy','sale identity snapshot does not change on reprint');
auth()->setUser($cashier);
$docs=app(DocumentController::class);
$html=$docs->sale(asRequest($cashier,'/print/sales/'.$printSale),$printSale)->getContent();
verify(str_contains($html,'Fictional Test Pharmacy') && str_contains($html,'75 AFN'),'receipt identity and exact change rendered');
verify(str_contains($docs->sale(asRequest($cashier,'/print/sales/'.$printSale,['format'=>'thermal']),$printSale)->getContent(),'format-thermal'),'thermal print view');
$otherSale=(int)DB::table('sales')->where('user_id',$manager->id)->value('id');
refuses(fn()=>$docs->sale(asRequest($cashier,'/print/sales/'.$otherSale),$otherSale),404,'cashier cannot print another staff receipt');
refuses(fn()=>app(SalesController::class)->receipt($otherSale),404,'cashier cannot read another staff receipt');
$managed->is_active=true;$managed->save();
refuses(fn()=>$docs->sale(asRequest($managed,'/print/sales/'.$printSale),$printSale),403,'explicit print restriction enforced');
auth()->setUser($manager);
foreach(['staff'=>fn()=>app(StaffController::class)->index(asRequest($manager,'/staff')),
    'staff-edit'=>fn()=>app(StaffController::class)->edit(asRequest($manager,'/staff/'.$managed->id),$managed->id),
    'audit'=>fn()=>app(StaffController::class)->audit(asRequest($manager,'/access-audit')),
    'print-settings'=>fn()=>app(DocumentController::class)->settings(asRequest($manager,'/print-settings')),
    'inbox'=>fn()=>$notifications->index(asRequest($manager,'/notifications'))] as $name=>$render) verify(strlen($render()->render())>1000,'render '.$name);
$purchase=(int)DB::table('purchases')->value('id');
verify(str_contains($docs->purchase(asRequest($manager,'/print/purchases/'.$purchase),$purchase)->getContent(),'GOODS RECEIPT'),'purchase receipt rendering');
verify(str_contains(app(\App\Http\Controllers\ErpController::class)->finance(asRequest($manager,'/finance',['print'=>1]))->render(),'MANAGEMENT REPORT'),'financial statement printing');
echo "PASS workspace controls suite complete\n";
