<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            Route::middleware('web')->group(base_path('routes/rx-templates.php'));
            Route::middleware('web')->group(base_path('routes/rx-workspace.php'));
            Route::middleware('web')->group(base_path('routes/operations.php'));
        }
    )
    ->withMiddleware(fn ($middleware) => $middleware->redirectGuestsTo('/login'))
    ->withExceptions(function ($exceptions) {
        $exceptions->dontFlash(['actor_password', 'new_password', 'new_password_confirmation', 'patient_code', 'prescriber', 'directions', 'clinical']);
    })
    ->create();
