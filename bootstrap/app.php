<?php

use App\Http\Middleware\ApplyBusinessSettings;
use App\Http\Middleware\EnsureCustomerProfile;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [ApplyBusinessSettings::class, SecurityHeaders::class]);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'customer.profile' => EnsureCustomerProfile::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('customer/*')
            ? route('customer.login')
            : route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
