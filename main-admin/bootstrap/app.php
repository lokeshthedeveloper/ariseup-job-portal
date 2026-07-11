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
            'is_employer'      => \App\Http\Middleware\IsEmployer::class,
            'is_employee'      => \App\Http\Middleware\IsEmployee::class,
            'company.verified' => \App\Http\Middleware\EnsureCompanyVerified::class,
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

        // Redirect unauthenticated users to the appropriate login page
        // based on which guard / route group they belong to.
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('admin/*') || $request->routeIs('admin.*')) {
                return route('admin.login');
            }

            if ($request->is('company/*') || $request->routeIs('company.*')) {
                return route('company.login');
            }

            if ($request->is('employer/*') || $request->routeIs('employer.*')) {
                return route('employer.login');
            }

            if ($request->is('employee/*') || $request->routeIs('employee.*')) {
                return route('employee.login');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
