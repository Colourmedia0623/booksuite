<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'member' => \App\Http\Middleware\Member::class,
            'role' => \App\Http\Middleware\Role::class,
            'admin' => \App\Http\Middleware\Admin::class,
            'feature' => \App\Http\Middleware\Feature::class,
        ]);
        $middleware->prepend(\App\Http\Middleware\VenueHost::class); // a venue's own address, before routing
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class); // browser security headers on every response
        $middleware->web(prepend: [\App\Http\Middleware\SplitDomains::class, \App\Http\Middleware\ModernImages::class], append: [\App\Http\Middleware\GuestLanguage::class, \App\Http\Middleware\TillDemoGuard::class]);
        $middleware->validateCsrfTokens(except: ['chat/*', 'stripe/webhook', 'ses/events', 'sms/inbound', 'u/*', 'r/*/book', 'r/*/order', 'r/*/leisure/book', 'r/*/waitlist', 'r/*/events/*', 'k/*', 'r/*/tip', 'p/*', 'hooks/*']);
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/app');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Email the platform owner about real errors (not 404s or form mistakes).
        $exceptions->report(function (\Throwable $e) {
            \App\Support\Alerts::exception($e);
        });
    })->create();
