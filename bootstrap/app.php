<?php

use Illuminate\Foundation\Application;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(fn ($middleware) => $middleware->redirectGuestsTo('/login'))
    ->withExceptions(function ($exceptions) {
        $exceptions->dontFlash(['actor_password', 'new_password', 'new_password_confirmation', 'patient_code', 'prescriber', 'directions']);
    })
    ->create();
