<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'onboarding.completed' => \App\Http\Middleware\EnsureOnboardingComplete::class,
            'setlocale' => \App\Http\Middleware\SetLocale::class,
        ]);

        // En vez de mandar a la página /login, volvemos a donde estaba el visitante
        // con una bandera en la URL para que AuthModal se abra solo (ver AuthModal::mount()).
        $middleware->redirectGuestsTo(function ($request) {
            $target = url()->previous(route('tienda'));
            $separator = str_contains($target, '?') ? '&' : '?';

            return $target . $separator . 'auth=login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
