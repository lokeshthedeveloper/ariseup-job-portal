<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if (! $request->expectsJson()) {
            // Check if the request is for company routes
            if ($request->is('company/*') || $request->routeIs('company.*')) {
                return route('company.login');
            }

            // Check if the request is for employer routes
            if ($request->is('employer/*') || $request->routeIs('employer.*')) {
                return route('employer.login');
            }

            // Check if the request is for employee routes
            if ($request->is('employee/*') || $request->routeIs('employee.*')) {
                return route('employee.login');
            }

            // Default redirect for other routes
            return route('login');
        }

        return null;
    }
}
