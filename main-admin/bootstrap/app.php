<?php

use App\Http\Middleware\CheckFeaturePermission;
use App\Http\Middleware\EnsureCompanyVerified;
use App\Http\Middleware\EnsureTokenMatchesTenant;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsCompany;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxiesRaw = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'));
        $trustedProxies = $trustedProxiesRaw === '*'
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $trustedProxiesRaw))));

        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->alias([
            'admin' => IsAdmin::class,
            'is_company' => IsCompany::class,
            'company.verified' => EnsureCompanyVerified::class,
            'resolve_tenant' => ResolveTenant::class,
            'tenant_token' => EnsureTokenMatchesTenant::class,
            'permission' => CheckFeaturePermission::class,
        ]);

        // Ensure CORS and security headers run first cleanly
        $middleware->prepend(HandleCors::class);
        $middleware->append(SecurityHeadersMiddleware::class);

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
