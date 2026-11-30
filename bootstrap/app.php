<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function () {
            // routes/web.php still uses 'Controller@method' strings, so keep the
            // controller namespace that RouteServiceProvider used to add.
            \Illuminate\Support\Facades\Route::middleware('web')
                ->namespace('App\Http\Controllers')
                ->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel Cloud (and any load balancer) terminates HTTPS in front of the app.
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'update_component_form',
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/home');

        $middleware->alias([
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        \Sentry\Laravel\Integration::handles($exceptions);

        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            flash('Access Denied.', "You're not authorized.", 'warning');

            return back();
        });
    })->create();
