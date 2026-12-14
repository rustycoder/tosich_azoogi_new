<?php

use App\Http\Middleware\EnsureCanManageContent;
use App\Http\Middleware\EnsureUserCanAccessDashboard;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\RedirectWwwToApexHost;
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
        $middleware->prepend(RedirectWwwToApexHost::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => $request->user()?->canAccessDashboard() ? '/dashboard' : '/products');
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'can.manage' => EnsureCanManageContent::class,
            'dashboard.access' => EnsureUserCanAccessDashboard::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
