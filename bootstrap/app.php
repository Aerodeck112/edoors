<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [\App\Http\Middleware\TrailingSlash::class], append: [\App\Http\Middleware\SecurityHeaders::class]);
        $middleware->alias([
            'locale' => \App\Http\Middleware\SetLocale::class,
            'panou' => \App\Http\Middleware\AdminAccess::class,
            'can.do' => \App\Http\Middleware\RequirePermission::class,
            'mfa.fresh' => \App\Http\Middleware\RequireFreshMfa::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('panou.login'));
        $middleware->encryptCookies(except: ['edoors_consent']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Jurnalele nu trebuie să conțină date personale din formulare.
        $exceptions->dontFlash(['password', 'password_confirmation', 'code', 'phone', 'email', 'name', 'message']);
        $exceptions->context(fn () => []);
    })->create();
