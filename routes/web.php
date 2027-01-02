<?php

use App\Http\Controllers\{DocumentController, ErpController, InventoryController, NotificationController, PrescriptionController, SalesController, StaffController};
use App\Http\Middleware\WorkspaceAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Route};

Route::view('/login','login')->name('login');
Route::post('/login',function(Request $request) {
    $credentials=$request->validate(['email'=>'required|email','password'=>'required|string']);
    if (! Auth::attempt($credentials+['is_active'=>true])) return back()->withErrors(['email'=>'Check your email and password or ask a manager to review your access.']);
    $request->session()->regenerate();
    $request->session()->put('access_version',$request->user()->access_version);
    return redirect('/');
})->middleware('throttle:8,1');

Route::middleware(['auth',WorkspaceAccess::class])->group(function() {
    Route::post('/logout',function(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/login');
    });
    Route::get('/',[SalesController::class,'dashboard']);
    $routes=[
        ['get','/pos',SalesController::class,'pos','sales.create'],
        ['post','/sales',SalesController::class,'sell','sales.create'],
        ['get','/sales',SalesController::class,'history','sales.view'],
        ['get','/sales/{id}',SalesController::class,'receipt','sales.view'],
        ['get','/inventory',InventoryController::class,'index','inventory.view'],
        ['post','/inventory',InventoryController::class,'create','inventory.manage'],
        ['post','/inventory/{id}',InventoryController::class,'price','inventory.manage'],
        ['get','/suppliers',InventoryController::class,'suppliers','suppliers.view'],
        ['post','/suppliers',InventoryController::class,'addSupplier','suppliers.manage'],
        ['get','/stock',InventoryController::class,'stock','stock.view'],
        ['post','/stock',InventoryController::class,'receive','purchases.create'],
        ['post','/withdraw',InventoryController::class,'withdraw','stock.withdraw'],
        ['get','/purchases',ErpController::class,'purchases','purchases.view'],
        ['post','/purchases',ErpController::class,'receive','purchases.create'],
        ['post','/purchases/pay',ErpController::class,'pay','purchases.pay'],
        ['get','/finance',ErpController::class,'finance','finance.view'],
        ['post','/finance/open',ErpController::class,'open','finance.close'],
        ['post','/finance/cash',ErpController::class,'cash','finance.cash'],
        ['post','/finance/close',ErpController::class,'close','finance.close'],
        ['get','/stock-ledger',ErpController::class,'inventory','stock.view'],
        ['post','/stock-ledger/write-down',ErpController::class,'writeDown','stock.write_down'],
        ['get','/prescriptions',PrescriptionController::class,'index','prescriptions.manage'],
        ['get','/prescriptions/{id}',PrescriptionController::class,'show','prescriptions.manage'],
        ['post','/prescriptions/{id}',PrescriptionController::class,'verify','prescriptions.manage'],
        ['get','/staff',StaffController::class,'index','users.manage'],
        ['post','/staff',StaffController::class,'create','users.manage'],
        ['get','/staff/{id}',StaffController::class,'edit','users.manage'],
        ['post','/staff/{id}',StaffController::class,'update','users.manage'],
        ['get','/access-audit',StaffController::class,'audit','audit.view'],
        ['get','/print-settings',DocumentController::class,'settings','settings.manage'],
        ['post','/print-settings',DocumentController::class,'saveSettings','settings.manage'],
        ['get','/print/sales/{id}',DocumentController::class,'sale','documents.print'],
        ['get','/print/purchases/{id}',DocumentController::class,'purchase','documents.print'],
    ];
    foreach($routes as [$method,$uri,$controller,$action,$permission]) {
        Route::$method($uri,[$controller,$action])->middleware(WorkspaceAccess::class.':'.$permission)->whereNumber('id');
    }
    Route::get('/notifications',[NotificationController::class,'index'])->middleware('throttle:60,1');
    Route::post('/notifications/read-all',[NotificationController::class,'all']);
    Route::post('/notifications/{id}/read',[NotificationController::class,'read'])->whereUuid('id');
    Route::post('/notifications/{id}/open',[NotificationController::class,'open'])->whereUuid('id');
});
