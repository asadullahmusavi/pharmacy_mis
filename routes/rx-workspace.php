<?php

use App\Http\Controllers\PrescriptionWorkspaceController;
use App\Http\Middleware\WorkspaceAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth',WorkspaceAccess::class,WorkspaceAccess::class.':prescriptions.manage'])->group(function() {
    Route::get('/prescriptions/start',[PrescriptionWorkspaceController::class,'start']);
    Route::post('/prescriptions/start',[PrescriptionWorkspaceController::class,'attach']);
    Route::get('/prescriptions/examples',[PrescriptionWorkspaceController::class,'examples']);
    Route::get('/prescriptions/examples/{key}/print',[PrescriptionWorkspaceController::class,'examplePrint'])
        ->where('key','[a-z0-9-]+');
});
