<?php

use App\Http\Controllers\RxTemplateController;
use App\Http\Middleware\WorkspaceAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth',WorkspaceAccess::class.':settings.manage'])->group(function () {
    Route::get('/prescription-templates',[RxTemplateController::class,'index']);
    Route::get('/prescription-templates/create',[RxTemplateController::class,'edit']);
    Route::post('/prescription-templates/preview',[RxTemplateController::class,'preview'])->middleware('throttle:120,1');
    Route::post('/prescription-templates',[RxTemplateController::class,'save']);
    Route::get('/prescription-templates/{id}/edit',[RxTemplateController::class,'edit'])->whereNumber('id');
    Route::post('/prescription-templates/{id}',[RxTemplateController::class,'save'])->whereNumber('id');
    Route::get('/prescription-templates/{id}/print',[RxTemplateController::class,'blank'])->whereNumber('id');
});
