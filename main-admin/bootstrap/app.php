<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin'            => \App\Http\Middleware\IsAdmin::class,
            'is_company'       => \App\Http\Middleware\IsCompany::class,
            'company.verified' => \App\Http\Middleware\EnsureCompanyVerified::class,
            'resolve_tenant'   => \App\Http\Middleware\ResolveTenant::class,
            'tenant_token'     => \App\Http\Middleware\EnsureTokenMatchesTenant::class,
            'permission'       => \App\Http\Middleware\CheckFeaturePermission::class,
        ]);

        // Ensure CORS middleware is active and runs first
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        // Exclude API-style routes from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'company/register-step1',
            'company/register-step2',
            'company/verify-otp',
            'company/verify-both-otps',
            'company/resend-otp',
        ]);

        // Redirect unauthenticated web guests to the appropriate portal login page.
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            if ($request->is('admin/*') || $request->routeIs('admin.*')) {
                return route('admin.login');
            }

            if ($request->is('company/*') || $request->routeIs('company.*')) {
                return route('company.login');
            }

            return url('/');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
