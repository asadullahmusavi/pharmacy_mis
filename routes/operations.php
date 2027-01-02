<?php
use App\Http\Controllers\OperationsController as Operations;
use App\Http\Middleware\WorkspaceAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth',WorkspaceAccess::class])->group(function() {
    Route::get('/catalog/search',[Operations::class,'search'])->middleware('throttle:180,1');
    $routes=[
        ['get','/inventory/{id}/manage','product','inventory.manage'],
        ['post','/inventory/{id}/metadata','metadata','inventory.manage'],
        ['post','/inventory/{id}/barcodes','barcode','inventory.barcodes'],
        ['post','/barcodes/{id}/remove','removeBarcode','inventory.barcodes'],
        ['post','/inventory/{id}/lifecycle','lifecycle','inventory.archive'],
        ['get','/drug-recovery','recovery','inventory.archive'],
        ['get','/shelves','shelves','stock.view'],
        ['post','/shelves','shelf','stock.locations'],
        ['post','/shelves/{id}','shelf','stock.locations'],
        ['post','/batch-location','locate','stock.locations'],
        ['get','/stock-losses','losses','stock.view'],
        ['get','/roles','roles','roles.manage'],
        ['post','/roles','role','roles.manage'],
        ['post','/roles/{id}','role','roles.manage'],
        ['get','/attendance','attendance','attendance.self'],
        ['post','/attendance','clock','attendance.self'],
    ];
    foreach($routes as [$method,$uri,$action,$permission]) {
        $route=Route::$method($uri,[Operations::class,$action])->middleware(WorkspaceAccess::class.':'.$permission)->whereNumber('id');
        if ($method==='post') $route->middleware('throttle:30,1');
    }
});
