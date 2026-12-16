<?php

use App\Http\Middleware\Access;
use App\Http\Middleware\WebPolicy;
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
        $middleware->alias(['access' => Access::class]);
        $middleware->web(prepend: [WebPolicy::class]);
        $middleware->redirectUsersTo(fn (Request $request) => route(match ($request->user()?->role) {
            'owner' => 'dashboard','cashier' => 'pos','superadmin' => 'admin.index', default => 'settings.index'
        }));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
